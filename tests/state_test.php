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

namespace block_sitepet;

use block_sitepet\local\health;
use block_sitepet\local\state;

/**
 * Tests for the pet's stored state: feeds, streaks and growth.
 *
 * @package    block_sitepet
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_sitepet\local\state
 */
final class state_test extends \advanced_testcase {
    /** @var int Noon on 2026-11-10 UTC. */
    const START = 1794312000;

    /**
     * A problem of the given severity.
     *
     * @param int $severity severity
     * @return array
     */
    protected function problem(int $severity): array {
        return ['condition' => 'cold', 'severity' => $severity, 'source' => 'core_embed', 'input' => 'security',
            'stringid' => 'checksecurity', 'a' => 'Embed', 'url' => '/report/security/index.php'];
    }

    /**
     * Live one day: a feed and a check-up at noon.
     *
     * @param \stdClass $state state
     * @param int $day day number from START
     * @param array $problems problems found that day
     */
    protected function live_day(\stdClass $state, int $day, array $problems = []): void {
        $time = self::START + $day * DAYSECS;
        state::feed($state, $time);
        state::record($state, $problems, $time);
    }

    /**
     * Feeds are counted per day and reset at midnight.
     */
    public function test_feeds(): void {
        $this->resetAfterTest();
        $this->setTimezone('UTC');
        $state = state::fresh();
        state::feed($state, self::START);
        state::feed($state, self::START + 60);
        $this->assertSame(2, $state->feedstoday);
        $this->assertSame('20261110', $state->day);

        state::feed($state, self::START + DAYSECS);
        $this->assertSame(1, $state->feedstoday);
        $this->assertSame(3, $state->feedstotal);
    }

    /**
     * Healthy streaks grow the pet, unwell streaks shrink it, and it never dies.
     */
    public function test_growth_and_shrinking(): void {
        $this->resetAfterTest();
        $this->setTimezone('UTC');
        $state = state::fresh();
        $this->assertSame(1, $state->stage);

        // Days 0-9 healthy (minor problems do not spoil a day). Each day closes when the next begins.
        for ($day = 0; $day <= 9; $day++) {
            $this->live_day($state, $day, $day % 2 ? [$this->problem(health::SEV_MINOR)] : []);
        }
        // Closed days 0-8: 9 healthy days = three growth steps (every 3 days), capped at STAGES.
        $this->assertSame(9, $state->streak);
        $this->assertSame(4, $state->stage);

        // Twelve unwell days: shrinks every 3 days, but never below a hatchling.
        for ($day = 10; $day <= 22; $day++) {
            $this->live_day($state, $day, [$this->problem(health::SEV_MODERATE)]);
        }
        // Closed day 9 healthy (streak 10), then days 10-21 unwell.
        $this->assertSame(0, $state->streak);
        $this->assertSame(12, $state->badstreak);
        $this->assertSame(1, $state->stage);
        $this->assertCount(state::RECENT_DAYS, $state->recent);
        $this->assertFalse(end($state->recent)['healthy']);
    }

    /**
     * Days without any check-up (cron down) count as unwell.
     */
    public function test_missed_days_are_unwell(): void {
        $this->resetAfterTest();
        $this->setTimezone('UTC');
        set_config('growdays', 1, 'block_sitepet');
        set_config('shrinkdays', 2, 'block_sitepet');
        $state = state::fresh();

        $this->live_day($state, 0);
        $this->live_day($state, 1);
        $this->live_day($state, 2);
        $this->assertSame(3, $state->stage);

        // Cron stops for four days; the next check-up is on day 6.
        $this->live_day($state, 6);
        // Closed: day 2 healthy, days 3-5 unwell (three days, shrink at 2).
        $this->assertSame(3, $state->badstreak);
        $this->assertSame(3, $state->stage);
        $this->assertSame(
            ['20261110', '20261111', '20261112', '20261113', '20261114', '20261115'],
            array_column($state->recent, 'day')
        );
        $this->assertSame([true, true, true, false, false, false], array_column($state->recent, 'healthy'));
    }

    /**
     * Saved state loads back, and a damaged value falls back to a fresh pet.
     */
    public function test_save_and_load(): void {
        $this->resetAfterTest();
        $this->setTimezone('UTC');
        $state = state::fresh();
        $this->live_day($state, 0, [$this->problem(health::SEV_SERIOUS)]);
        state::save($state);

        $loaded = state::load();
        $this->assertSame(health::SEV_SERIOUS, $loaded->severity);
        $this->assertSame('cold', $loaded->problems[0]['condition']);
        $this->assertSame(1, $loaded->daychecks);

        set_config('state', '{not json', 'block_sitepet');
        $this->assertEquals(state::fresh(), state::load());
    }
}
