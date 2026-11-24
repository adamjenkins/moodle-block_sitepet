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
 * The pet's personality: what it remembers, what it says and how its look changes with events, time and history.
 *
 * Health decides the condition (health.php). This class only adds memory and character on top:
 *  - events: things that happened (a cron outage, a fix, an update, a record day), kept in the state
 *  - tracking after each check-up: failing tasks, disk space, plugin updates, core updates, site traffic
 *  - a trait (anxious, confident, eager, easygoing) that grows from the pet's history
 *  - one speech line and a few look changes at render time, for the viewer's own time of day
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class story {
    /** @var int Events kept in the state. */
    const MAX_EVENTS = 40;

    /** @var int[] Healthy streaks (days) worth a celebration. */
    const STREAK_MILESTONES = [7, 30, 100, 365];

    /** @var int A failing task is complained about by name after this many days. */
    const TASK_NAG_DAYS = 3;

    /** @var int Plugin updates waiting this many days make the pet nag. */
    const FLEA_NAG_DAYS = 30;

    /** @var int An update installed within this many days of the pet noticing it counts as quick. */
    const QUICK_UPDATE_DAYS = 7;

    /** @var int Days of traffic history needed before "quiet" and "record" mean anything. */
    const TRAFFIC_MIN_DAYS = 7;

    /** @var int Days of traffic history kept. */
    const TRAFFIC_DAYS = 28;

    /** @var string[] Traits, as returned by get_trait(). */
    const TRAITS = ['anxious', 'confident', 'eager', 'easygoing'];

    /** @var string[] Event types that give the pet something to say for a day, most interesting first. */
    const TALKING_EVENTS = ['updated', 'bath', 'record', 'streak', 'age100', 'fixed', 'recurring', 'diskfreed', 'forgiven',
        'cronoutage'];

    /**
     * Remember something that happened.
     *
     * @param \stdClass $state state
     * @param string $type event type
     * @param int $time when
     * @param mixed $a details (scalar or array, JSON-safe)
     */
    public static function add_event(\stdClass $state, string $type, int $time, $a = null): void {
        $state->events[] = ['type' => $type, 'time' => $time, 'a' => $a];
        $state->events = array_slice($state->events, -self::MAX_EVENTS);
    }

    /**
     * The newest event of a type.
     *
     * @param \stdClass $state state
     * @param string $type event type
     * @return array|null event
     */
    public static function last_event(\stdClass $state, string $type): ?array {
        for ($i = count($state->events) - 1; $i >= 0; $i--) {
            if (($state->events[$i]['type'] ?? '') === $type) {
                return $state->events[$i];
            }
        }
        return null;
    }

    /**
     * On every feed: a long gap since the last feed means cron was down, and the pet holds a grudge.
     *
     * @param \stdClass $state state
     * @param int $now current time
     */
    public static function feed(\stdClass $state, int $now): void {
        $last = (int)$state->lastfeed;
        $outage = max(HOURSECS, settings::int('cronhungry'));
        if ($last > 0 && $now - $last >= $outage) {
            self::add_event($state, 'cronoutage', $now, $now - $last);
        }
        $state->lastfeed = $now;
    }

    /**
     * After a check-up: track everything the stories need.
     *
     * @param \stdClass $state state (after state::record())
     * @param array[] $oldproblems problems of the previous check-up
     * @param array[] $problems problems found now
     * @param int $now current time
     */
    public static function after_checkup(\stdClass $state, array $oldproblems, array $problems, int $now): void {
        if (empty($state->born)) {
            $state->born = $now;
        }
        self::track_problems($state, $oldproblems, $problems, $now);
        self::track_fleas($state, $problems, $now);
        self::track_tasks($state, self::failing_tasks(), $now);
        $free = function_exists('disk_free_space') ? @disk_free_space(self::dataroot()) : false;
        $total = function_exists('disk_total_space') ? @disk_total_space(self::dataroot()) : false;
        if ($free !== false && $total) {
            self::track_disk($state, (float)$free, (float)$total, $now);
        }
        self::track_update($state, $now);
        if ($now - (int)$state->activetime >= HOURSECS) {
            self::track_traffic($state, self::active_users($now), $now);
        }
        self::track_forgiveness($state, $now);
        self::track_age($state, $now);
    }

    /**
     * The data root.
     *
     * @return string
     */
    protected static function dataroot(): string {
        global $CFG;
        return $CFG->dataroot;
    }

    /**
     * Problems that went away were fixed; problems that came back are remembered.
     *
     * Cron, core and plugin updates have their own stories, and checks an admin ignores are not "fixed".
     *
     * @param \stdClass $state state
     * @param array[] $oldproblems previous problems
     * @param array[] $problems current problems
     * @param int $now current time
     */
    public static function track_problems(\stdClass $state, array $oldproblems, array $problems, int $now): void {
        $skip = array_merge(['cron', 'upgrades', 'plugins'], health::ignored_checks());
        $bysource = function (array $list) use ($skip): array {
            $map = [];
            foreach ($list as $problem) {
                $source = (string)($problem['source'] ?? '');
                if ($source !== '' && !in_array($source, $skip)) {
                    $map[$source] = $problem;
                }
            }
            return $map;
        };
        $old = $bysource($oldproblems);
        $new = $bysource($problems);
        $since = (array)$state->problemsince;
        $log = (array)$state->problemlog;

        foreach ($new as $source => $problem) {
            if (isset($old[$source])) {
                $since[$source] = $since[$source] ?? $now;
                continue;
            }
            $since[$source] = $now;
            if (isset($log[$source])) {
                self::add_event($state, 'recurring', $now, ['name' => notifier::problem_text($problem),
                    'last' => (int)$log[$source]['end'], 'days' => (int)$log[$source]['days']]);
            }
        }
        foreach ($old as $source => $problem) {
            if (isset($new[$source])) {
                continue;
            }
            $start = (int)($since[$source] ?? $now);
            $days = (int)floor(max(0, $now - $start) / DAYSECS);
            $name = notifier::problem_text($problem);
            $log[$source] = ['name' => $name, 'end' => $now, 'days' => $days];
            unset($since[$source]);
            self::add_event($state, 'fixed', $now, ['name' => $name, 'days' => $days]);
        }
        $state->problemsince = $since;
        $state->problemlog = $log;
    }

    /**
     * Plugin updates: remember when the fleas arrived; when they all go, the pet has a bath.
     *
     * @param \stdClass $state state
     * @param array[] $problems current problems
     * @param int $now current time
     */
    public static function track_fleas(\stdClass $state, array $problems, int $now): void {
        $count = 0;
        foreach ($problems as $problem) {
            if (($problem['source'] ?? '') === 'plugins') {
                $count = (int)$problem['a'];
            }
        }
        if ($count > 0 && empty($state->pluginsseen)) {
            $state->pluginsseen = $now;
        } else if ($count === 0 && !empty($state->pluginsseen)) {
            if (in_array('plugins', health::enabled_inputs())) {
                self::add_event($state, 'bath', $now);
            }
            $state->pluginsseen = 0;
        }
    }

    /**
     * Scheduled tasks failing right now (core retries them with a growing fail delay).
     *
     * @return string[] task class names
     */
    public static function failing_tasks(): array {
        global $DB;
        return array_values($DB->get_fieldset_select('task_scheduled', 'classname', 'faildelay > 0 AND disabled = 0'));
    }

    /**
     * Remember since when each task has been failing.
     *
     * @param \stdClass $state state
     * @param string[] $failing task class names failing now
     * @param int $now current time
     */
    public static function track_tasks(\stdClass $state, array $failing, int $now): void {
        $before = (array)$state->taskfails;
        $after = [];
        foreach ($failing as $classname) {
            $after[$classname] = (int)($before[$classname] ?? $now);
        }
        $state->taskfails = $after;
    }

    /**
     * Disk space: a big drop in use since the last check-up is weight lost.
     *
     * @param \stdClass $state state
     * @param float $free free bytes now
     * @param float $total total bytes
     * @param int $now current time
     */
    public static function track_disk(\stdClass $state, float $free, float $total, int $now): void {
        $previous = (float)$state->diskfree;
        $gained = $free - $previous;
        if ($previous > 0 && $gained >= max(1024 * 1024 * 1024, $total * 0.02)) {
            self::add_event($state, 'diskfreed', $now, $gained);
        }
        $state->diskfree = $free;
        $state->disktotal = $total;
    }

    /**
     * A core update the pet was waiting for has been installed: was it quick?
     *
     * @param \stdClass $state state
     * @param int $now current time
     */
    public static function track_update(\stdClass $state, int $now): void {
        global $CFG;
        $seen = json_decode((string)get_config('block_sitepet', 'releaseseen'), true);
        if (!is_array($seen) || !empty($seen['done']) || empty($seen['version'])) {
            return;
        }
        if ((float)$CFG->version < (float)$seen['version']) {
            return;
        }
        $days = (int)floor(max(0, $now - (int)$seen['time']) / DAYSECS);
        $quick = $days < self::QUICK_UPDATE_DAYS;
        if ($quick) {
            $state->quickupdates++;
        } else {
            $state->slowupdates++;
        }
        self::add_event($state, 'updated', $now, ['release' => (string)$CFG->release, 'days' => $days, 'quick' => $quick]);
        $seen['done'] = 1;
        set_config('releaseseen', json_encode($seen), 'block_sitepet');
    }

    /**
     * People who used the site in the last 24 hours.
     *
     * @param int $now current time
     * @return int
     */
    public static function active_users(int $now): int {
        global $DB;
        return $DB->count_records_select(
            'user',
            'deleted = 0 AND suspended = 0 AND lastaccess > :since',
            ['since' => $now - DAYSECS]
        );
    }

    /**
     * Site traffic (checked at most hourly): keep today's peak, celebrate a record.
     *
     * @param \stdClass $state state
     * @param int $count people active in the last 24 hours
     * @param int $now current time
     */
    public static function track_traffic(\stdClass $state, int $count, int $now): void {
        $state->activetime = $now;
        $state->activecount = $count;
        $state->activepeak = max((int)$state->activepeak, $count);
        $history = (array)$state->activehistory;
        if (count($history) < self::TRAFFIC_MIN_DAYS || $count < 10 || $count <= max($history)) {
            return;
        }
        $last = self::last_event($state, 'record');
        if ($last && state::day_key((int)$last['time']) === state::day_key($now)) {
            return;
        }
        self::add_event($state, 'record', $now, $count);
    }

    /**
     * Whether the site is unusually quiet (under 30% of the usual daily visitors).
     *
     * @param \stdClass $state state
     * @return bool
     */
    public static function is_quiet(\stdClass $state): bool {
        $history = (array)$state->activehistory;
        if (count($history) < self::TRAFFIC_MIN_DAYS || empty($state->activetime)) {
            return false;
        }
        $average = array_sum($history) / count($history);
        return $average >= 5 && (int)$state->activecount < $average * 0.3;
    }

    /**
     * A week after the last cron outage, the pet forgives.
     *
     * @param \stdClass $state state
     * @param int $now current time
     */
    public static function track_forgiveness(\stdClass $state, int $now): void {
        $outage = self::last_event($state, 'cronoutage');
        if (!$outage || $now - (int)$outage['time'] < WEEKSECS) {
            return;
        }
        $forgiven = self::last_event($state, 'forgiven');
        if ($forgiven && (int)$forgiven['time'] > (int)$outage['time']) {
            return;
        }
        self::add_event($state, 'forgiven', $now);
    }

    /**
     * The pet's 100th day.
     *
     * @param \stdClass $state state
     * @param int $now current time
     */
    public static function track_age(\stdClass $state, int $now): void {
        if (empty($state->born) || in_array('age100', (array)$state->milestones)) {
            return;
        }
        if ($now - (int)$state->born >= 100 * DAYSECS) {
            $state->milestones[] = 'age100';
            self::add_event($state, 'age100', $now);
        }
    }

    /**
     * The pet's character, grown from its history.
     *
     * @param \stdClass $state state
     * @return string one of self::TRAITS
     */
    public static function get_trait(\stdClass $state): string {
        $unwell = 0;
        foreach ((array)$state->recent as $day) {
            if (empty($day['healthy'])) {
                $unwell++;
            }
        }
        if ($unwell >= 5) {
            return 'anxious';
        }
        if ((int)$state->streak >= 14) {
            return 'confident';
        }
        if ((int)$state->quickupdates > 0 && (int)$state->quickupdates >= (int)$state->slowupdates) {
            return 'eager';
        }
        return 'easygoing';
    }

    /**
     * The season where the viewer is.
     *
     * @param \DateTimeImmutable $local viewer's local time
     * @return string winter, summer or '' (spring and autumn change nothing)
     */
    public static function season(\DateTimeImmutable $local): string {
        $hemisphere = get_config('block_sitepet', 'hemisphere');
        if ($hemisphere === 'none') {
            return '';
        }
        $month = (int)$local->format('n');
        $north = $hemisphere !== 'south';
        if (in_array($month, [12, 1, 2])) {
            return $north ? 'winter' : 'summer';
        }
        if (in_array($month, [6, 7, 8])) {
            return $north ? 'summer' : 'winter';
        }
        return '';
    }

    /**
     * Whether today (viewer's time) is the pet's birthday, a year or more after it hatched.
     *
     * @param \stdClass $state state
     * @param \DateTimeImmutable $local viewer's local time
     * @return int age in years on its birthday, 0 otherwise
     */
    public static function birthday(\stdClass $state, \DateTimeImmutable $local): int {
        if (empty($state->born)) {
            return 0;
        }
        $born = (new \DateTimeImmutable('@' . (int)$state->born))->setTimezone($local->getTimezone());
        $years = (int)$local->format('Y') - (int)$born->format('Y');
        return ($years >= 1 && $born->format('md') === $local->format('md')) ? $years : 0;
    }

    /**
     * What the pet says right now, if anything: news first, then nags, then the time of day, then small talk.
     *
     * @param \stdClass $state state
     * @param \DateTimeImmutable $local viewer's local time
     * @param bool $unwell whether any problem is showing now
     * @return string plain text, '' for nothing to say
     */
    public static function speech(\stdClass $state, \DateTimeImmutable $local, bool $unwell = false): string {
        $now = $local->getTimestamp();

        // News of the last day.
        $recent = [];
        foreach ($state->events as $event) {
            $rank = array_search($event['type'] ?? '', self::TALKING_EVENTS);
            if ($rank !== false && $now - (int)$event['time'] < DAYSECS && $now >= (int)$event['time']) {
                $recent[] = [$rank, -(int)$event['time'], $event];
            }
        }
        if ($recent) {
            sort($recent);
            return self::event_line($recent[0][2], $local);
        }

        // Nags.
        $taskfails = (array)$state->taskfails;
        if ($taskfails) {
            asort($taskfails);
            $since = reset($taskfails);
            $days = (int)floor(($now - $since) / DAYSECS);
            if ($days >= self::TASK_NAG_DAYS) {
                return get_string('say_taskfailing', 'block_sitepet', (object)['task' => key($taskfails), 'days' => $days]);
            }
        }
        if (!empty($state->pluginsseen)) {
            $days = (int)floor(($now - (int)$state->pluginsseen) / DAYSECS);
            if ($days >= self::FLEA_NAG_DAYS) {
                return get_string('say_fleasnag', 'block_sitepet', $days);
            }
        }

        // The time and the calendar.
        $hour = (int)$local->format('G');
        if ($hour < 5) {
            return get_string('say_latenight', 'block_sitepet');
        }
        if ($years = self::birthday($state, $local)) {
            return get_string($years === 1 ? 'say_birthday' : 'say_birthdays', 'block_sitepet', $years);
        }
        if ($local->format('md') === '0101') {
            return get_string('say_newyear', 'block_sitepet');
        }
        if (self::is_quiet($state)) {
            return get_string('say_quiet', 'block_sitepet');
        }
        if ($hour < 9) {
            return get_string('say_morning', 'block_sitepet');
        }

        // Small talk in character, a different line each day.
        $line = ((int)$local->format('z')) % 3 + 1;
        if ($unwell) {
            // The carefree lines would contradict the problem list.
            return get_string('say_unwell' . $line, 'block_sitepet');
        }
        return get_string('say_' . self::get_trait($state) . $line, 'block_sitepet');
    }

    /**
     * The line for an event.
     *
     * @param array $event event
     * @param \DateTimeImmutable $local viewer's local time
     * @return string
     */
    public static function event_line(array $event, \DateTimeImmutable $local): string {
        $a = $event['a'] ?? null;
        switch ($event['type']) {
            case 'updated':
                return get_string(
                    !empty($a['quick']) ? 'say_updatedquick' : 'say_updatedslow',
                    'block_sitepet',
                    (string)($a['release'] ?? '')
                );
            case 'record':
                return get_string('say_record', 'block_sitepet', (int)$a);
            case 'streak':
                return get_string('say_streak', 'block_sitepet', (int)$a);
            case 'fixed':
                $days = (int)($a['days'] ?? 0);
                $key = $days === 0 ? 'say_fixedfast' : ($days === 1 ? 'say_fixedday' : 'say_fixed');
                return get_string($key, 'block_sitepet', (object)$a);
            case 'recurring':
                $when = userdate((int)$a['last'], get_string('strftimemonthyear', 'langconfig'));
                return get_string('say_recurring', 'block_sitepet', (object)['name' => $a['name'], 'when' => $when,
                    'days' => (int)$a['days']]);
            case 'diskfreed':
                return get_string('say_diskfreed', 'block_sitepet', display_size((float)$a));
            case 'cronoutage':
                return get_string('say_cronoutage', 'block_sitepet', format_time((int)$a));
            default:
                return get_string('say_' . $event['type'], 'block_sitepet');
        }
    }

    /**
     * Change the skin flags for events, time, season and character.
     *
     * @param array $skin skin flags from pet::LOOKS (changed in place)
     * @param string $condition main condition
     * @param \stdClass $state state
     * @param \DateTimeImmutable $local viewer's local time
     * @param bool $hasproblems whether anything is wrong
     */
    public static function dress(
        array &$skin,
        string $condition,
        \stdClass $state,
        \DateTimeImmutable $local,
        bool $hasproblems
    ): void {
        $now = $local->getTimestamp();
        $recently = function (string $type) use ($state, $now): bool {
            $event = self::last_event($state, $type);
            return $event && $now - (int)$event['time'] < DAYSECS && $now >= (int)$event['time'];
        };
        $happy = $condition === 'happy';
        $hour = (int)$local->format('G');

        // A little rounder as the disk fills up.
        if (
            !empty($skin['bodynormal']) && (float)$state->disktotal > 0 &&
                1 - (float)$state->diskfree / (float)$state->disktotal >= 0.75
        ) {
            unset($skin['bodynormal']);
            $skin['bodyround'] = true;
        }
        if ($recently('bath')) {
            $skin['bubbles'] = true;
        }
        if ($recently('record') || $recently('streak') || $recently('age100')) {
            $skin['confetti'] = true;
        }
        if (self::birthday($state, $local)) {
            $skin['cake'] = true;
        }
        if ($hasproblems && self::get_trait($state) === 'anxious') {
            $skin['sweat'] = true;
        }
        if (!$happy) {
            return;
        }
        if ($hour < 5) {
            unset($skin['hat']);
            $skin['nightcap'] = true;
            return;
        }
        if (self::is_quiet($state)) {
            foreach (array_keys($skin) as $key) {
                if (strpos($key, 'eyes') === 0) {
                    unset($skin[$key]);
                }
            }
            $skin['eyeshalf'] = true;
        }
        $season = self::season($local);
        if ($season === 'winter' && $local->format('md') !== '0101') {
            unset($skin['hat']);
            $skin['beanie'] = true;
        } else if ($season === 'summer' && $hour >= 9 && $hour < 18) {
            $skin['sunglasses'] = true;
        }
    }

    /**
     * The weekly diary sent to administrators.
     *
     * @param \stdClass $state state
     * @param int $now current time
     * @return array [subject, plain text, HTML]
     */
    public static function diary(\stdClass $state, int $now): array {
        $name = notifier::pet_name();
        $days = array_slice((array)$state->recent, -7);
        $healthy = count(array_filter($days, function ($day) {
            return !empty($day['healthy']);
        }));
        $lines = [get_string('diary_days', 'block_sitepet', (object)['healthy' => $healthy, 'days' => count($days)])];

        foreach ($state->events as $event) {
            if ($now - (int)$event['time'] > WEEKSECS || $now < (int)$event['time']) {
                continue;
            }
            $line = self::diary_line($event);
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        $problems = [];
        foreach ($state->problems as $problem) {
            $problems[] = notifier::problem_text($problem);
        }
        $lines[] = $problems ? get_string('diary_problems', 'block_sitepet', implode('; ', $problems)) :
            get_string('diary_noproblems', 'block_sitepet');
        $signoff = get_string('diary_signoff_' . self::get_trait($state), 'block_sitepet', $name);

        $subject = get_string('diary_subject', 'block_sitepet', $name);
        $plain = implode("\n", array_map(function ($line) {
            return '- ' . $line;
        }, $lines)) . "\n\n" . $signoff;
        $items = '';
        foreach ($lines as $line) {
            $items .= \html_writer::tag('li', s($line));
        }
        $html = \html_writer::tag('ul', $items) . \html_writer::tag('p', s($signoff));
        return [$subject, $plain, $html];
    }

    /**
     * One past-tense diary line for an event.
     *
     * @param array $event event
     * @return string '' for events the diary skips
     */
    public static function diary_line(array $event): string {
        $a = $event['a'] ?? null;
        $date = userdate((int)$event['time'], get_string('strftimedaydate', 'langconfig'));
        switch ($event['type']) {
            case 'cronoutage':
                return get_string('diary_cronoutage', 'block_sitepet', (object)['length' => format_time((int)$a), 'date' => $date]);
            case 'fixed':
            case 'recurring':
                return get_string('diary_' . $event['type'], 'block_sitepet', (object)['name' => $a['name'],
                    'days' => (int)$a['days']]);
            case 'updated':
                return get_string('diary_updated', 'block_sitepet', (string)($a['release'] ?? ''));
            case 'diskfreed':
                return get_string('diary_diskfreed', 'block_sitepet', display_size((float)$a));
            case 'record':
            case 'streak':
                return get_string('diary_' . $event['type'], 'block_sitepet', (int)$a);
            case 'bath':
            case 'age100':
                return get_string('diary_' . $event['type'], 'block_sitepet');
            default:
                return '';
        }
    }

    /**
     * A plain-words explanation of a problem, if there is one.
     *
     * @param array $problem problem
     * @return string
     */
    public static function explanation(array $problem): string {
        $strings = get_string_manager();
        $stringid = (string)($problem['stringid'] ?? '');
        if (strpos($stringid, 'check') === 0) {
            $key = 'explain_' . ($problem['source'] ?? '');
            if ($strings->string_exists($key, 'block_sitepet')) {
                return get_string($key, 'block_sitepet');
            }
        }
        if ($strings->string_exists('explain_' . $stringid, 'block_sitepet')) {
            return get_string('explain_' . $stringid, 'block_sitepet');
        }
        return '';
    }
}
