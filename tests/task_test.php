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
use block_sitepet\local\notifier;
use block_sitepet\local\state;

/**
 * Tests for the scheduled task and the administrator notification.
 *
 * @package    block_sitepet
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_sitepet\task\check_health
 * @covers     \block_sitepet\local\notifier
 */
final class task_test extends \advanced_testcase {
    /**
     * An ill state.
     *
     * @return \stdClass
     */
    protected function ill_state(): \stdClass {
        $state = state::fresh();
        $state->problems = [['condition' => 'bedridden', 'severity' => health::SEV_CRITICAL, 'source' => 'core_riskxss',
            'input' => 'security', 'stringid' => 'checksecurity', 'a' => 'XSS trusted users',
            'url' => '/report/security/index.php?detail=core_riskxss']];
        $state->severity = health::SEV_CRITICAL;
        return $state;
    }

    /**
     * Each run is a feed; the check-up only runs once per interval.
     */
    public function test_task_feeds_and_checks_up(): void {
        $this->resetAfterTest();
        set_config('lastcronstart', time(), 'tool_task');
        set_config('notify', 0, 'block_sitepet');

        $task = new \block_sitepet\task\check_health();
        $this->expectOutputRegex('/Site pet check-up: \d+ problem\(s\)/');
        $task->execute();
        $state = state::load();
        $this->assertSame(1, $state->feedstoday);
        $this->assertGreaterThan(0, $state->timechecked);
        $this->assertSame(1, $state->daychecks);

        $task->execute();
        $state = state::load();
        $this->assertSame(2, $state->feedstoday);
        $this->assertSame(1, $state->daychecks, 'No second check-up inside the interval');
    }

    /**
     * Administrators are told once when the pet falls ill, then the throttle holds.
     */
    public function test_notification_is_sent_and_throttled(): void {
        $this->resetAfterTest();
        $now = time();
        $sink = $this->redirectMessages();

        $state = $this->ill_state();
        $this->assertSame(1, notifier::maybe_notify($state, health::SEV_NONE, $now));
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertSame('block_sitepet', $messages[0]->component);
        $this->assertSame('petill', $messages[0]->eventtype);
        $this->assertSame('Your Moodle is feeling poorly: Byte is ill', $messages[0]->subject);
        $this->assertStringContainsString('Security check: XSS trusted users', $messages[0]->fullmessage);
        $this->assertStringContainsString('/report/security/index.php?detail=core_riskxss', $messages[0]->fullmessage);
        $this->assertSame($now, $state->lastnotified);
        $sink->clear();

        // Recovered and ill again within the throttle: no second message.
        $this->assertSame(0, notifier::maybe_notify($state, health::SEV_NONE, $now + HOURSECS));
        // Still ill: no repeat even after the throttle.
        $this->assertSame(0, notifier::maybe_notify($state, health::SEV_CRITICAL, $now + 2 * DAYSECS));
        // Ill again after the throttle: told again.
        $this->assertSame(1, notifier::maybe_notify($state, health::SEV_MODERATE, $now + 2 * DAYSECS));
        $this->assertCount(1, $sink->get_messages());
        $sink->clear();

        // Switched off.
        set_config('notify', 0, 'block_sitepet');
        $this->assertSame(0, notifier::maybe_notify($this->ill_state(), health::SEV_NONE, $now));
        $this->assertCount(0, $sink->get_messages());
    }

    /**
     * A moderate problem is not "ill".
     */
    public function test_no_notification_when_not_ill(): void {
        $this->resetAfterTest();
        $sink = $this->redirectMessages();
        $state = $this->ill_state();
        $state->severity = health::SEV_MODERATE;
        $this->assertSame(0, notifier::maybe_notify($state, health::SEV_NONE, time()));
        $this->assertCount(0, $sink->get_messages());
    }
}
