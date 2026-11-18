<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace block_sitepet\local;

/**
 * The pet's stored state: last check-up, feeds, streaks, growth stage and recent days.
 *
 * Kept as one JSON value in the plugin config (config_plugins, MUC-cached), so a block
 * render reads it without a query of its own.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class state {
    /** @var int Number of growth stages (1 = hatchling .. STAGES). */
    const STAGES = 4;

    /** @var int Days kept in the recent-history strip. */
    const RECENT_DAYS = 14;

    /** @var int Longest gap (in days) caught up in one go. */
    const MAX_GAP = 60;

    /**
     * A fresh state for a newly hatched pet.
     *
     * @return \stdClass
     */
    public static function fresh(): \stdClass {
        return (object)[
            'stage' => 1,
            'streak' => 0,
            'badstreak' => 0,
            'day' => '',
            'dayworst' => 0,
            'daychecks' => 0,
            'feedstoday' => 0,
            'feedstotal' => 0,
            'problems' => [],
            'severity' => 0,
            'timechecked' => 0,
            'recent' => [],
            'lastnotified' => 0,
            // Story memory (story.php).
            'born' => 0,
            'lastfeed' => 0,
            'events' => [],
            'milestones' => [],
            'problemsince' => [],
            'problemlog' => [],
            'taskfails' => [],
            'diskfree' => 0,
            'disktotal' => 0,
            'pluginsseen' => 0,
            'activecount' => 0,
            'activetime' => 0,
            'activepeak' => 0,
            'activehistory' => [],
            'quickupdates' => 0,
            'slowupdates' => 0,
        ];
    }

    /**
     * Load the stored state.
     *
     * @return \stdClass
     */
    public static function load(): \stdClass {
        $state = self::fresh();
        $raw = get_config('block_sitepet', 'state');
        if ($raw) {
            $stored = json_decode($raw, true);
            if (is_array($stored)) {
                foreach ($stored as $key => $value) {
                    if (property_exists($state, $key)) {
                        $state->$key = $value;
                    }
                }
            }
        }
        $state->problems = is_array($state->problems) ? array_values($state->problems) : [];
        $state->recent = is_array($state->recent) ? array_values($state->recent) : [];
        foreach (['events', 'milestones', 'activehistory'] as $list) {
            $state->$list = is_array($state->$list) ? array_values($state->$list) : [];
        }
        foreach (['problemsince', 'problemlog', 'taskfails'] as $map) {
            $state->$map = is_array($state->$map) ? $state->$map : [];
        }
        $state->stage = max(1, min(self::STAGES, (int)$state->stage));
        return $state;
    }

    /**
     * Store the state.
     *
     * @param \stdClass $state state
     */
    public static function save(\stdClass $state): void {
        set_config('state', json_encode($state), 'block_sitepet');
    }

    /**
     * Day key (Ymd) in the server timezone.
     *
     * @param int $time timestamp
     * @return string
     */
    public static function day_key(int $time): string {
        $tz = \core_date::get_server_timezone_object();
        return (new \DateTimeImmutable('@' . $time))->setTimezone($tz)->format('Ymd');
    }

    /**
     * Count a successful cron run (the scheduled task runs once per cron run).
     *
     * @param \stdClass $state state
     * @param int $now current time
     */
    public static function feed(\stdClass $state, int $now): void {
        self::rollover($state, $now);
        story::feed($state, $now);
        $state->feedstoday++;
        $state->feedstotal++;
    }

    /**
     * Record a check-up.
     *
     * @param \stdClass $state state
     * @param array[] $problems problems found
     * @param int $now current time
     */
    public static function record(\stdClass $state, array $problems, int $now): void {
        self::rollover($state, $now);
        $state->problems = health::sort($problems);
        [, $severity] = health::summarise($problems);
        $state->severity = $severity;
        $state->timechecked = $now;
        $state->dayworst = max((int)$state->dayworst, $severity);
        $state->daychecks++;
    }

    /**
     * Close finished days: update streaks, grow or shrink, keep the recent strip.
     *
     * A day is healthy when at least one check-up ran and nothing worse than minor was found.
     * Days with no check-up at all (cron down) count as bad. The pet never dies: it only
     * shrinks back as far as a hatchling.
     *
     * @param \stdClass $state state
     * @param int $now current time
     */
    public static function rollover(\stdClass $state, int $now): void {
        $today = self::day_key($now);
        if ($state->day === '' || $state->day === null) {
            $state->day = $today;
            return;
        }
        if ($state->day >= $today) {
            return;
        }

        $tz = \core_date::get_server_timezone_object();
        $from = \DateTimeImmutable::createFromFormat('!Ymd', $state->day, $tz);
        $to = \DateTimeImmutable::createFromFormat('!Ymd', $today, $tz);
        $gap = $from && $to ? (int)$from->diff($to)->days : 1;

        // The day that was being recorded.
        self::close_day($state, $state->day, (int)$state->dayworst, (int)$state->daychecks, $now);
        // Whole days nobody checked on the pet.
        for ($i = 1; $i < min($gap, self::MAX_GAP); $i++) {
            self::close_day($state, $from->modify("+{$i} days")->format('Ymd'), health::SEV_CRITICAL, 0, $now);
        }

        // The day's busiest moment, for the traffic story.
        if (!empty($state->activetime)) {
            $state->activehistory[] = (int)$state->activepeak;
            $state->activehistory = array_slice($state->activehistory, -story::TRAFFIC_DAYS);
        }
        $state->activepeak = 0;

        $state->day = $today;
        $state->dayworst = 0;
        $state->daychecks = 0;
        $state->feedstoday = 0;
    }

    /**
     * Close one day.
     *
     * @param \stdClass $state state
     * @param string $day day key
     * @param int $worst worst severity that day
     * @param int $checks check-ups that day
     * @param int $now current time (for milestone events)
     */
    protected static function close_day(\stdClass $state, string $day, int $worst, int $checks, int $now): void {
        $healthy = $checks > 0 && $worst <= health::SEV_MINOR;
        $growdays = max(1, settings::int('growdays'));
        $shrinkdays = max(1, settings::int('shrinkdays'));

        if ($healthy) {
            $state->streak++;
            $state->badstreak = 0;
            if (in_array($state->streak, story::STREAK_MILESTONES)) {
                story::add_event($state, 'streak', $now, $state->streak);
            }
            if ($state->streak % $growdays === 0 && $state->stage < self::STAGES) {
                $state->stage++;
            }
        } else {
            $state->badstreak++;
            $state->streak = 0;
            if ($state->badstreak % $shrinkdays === 0 && $state->stage > 1) {
                $state->stage--;
            }
        }
        $state->recent[] = ['day' => $day, 'worst' => $worst, 'healthy' => $healthy];
        $state->recent = array_slice($state->recent, -self::RECENT_DAYS);
    }
}
