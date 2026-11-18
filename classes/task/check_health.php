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

namespace block_sitepet\task;

use block_sitepet\local\health;
use block_sitepet\local\notifier;
use block_sitepet\local\settings;
use block_sitepet\local\state;
use block_sitepet\local\story;

/**
 * Feeds the pet on every cron run and gives it a check-up every few minutes.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_health extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskcheckhealth', 'block_sitepet');
    }

    /**
     * Run the task.
     */
    public function execute() {
        $now = time();
        $state = state::load();
        $previous = (int)$state->severity;

        state::feed($state, $now);

        $interval = settings::int('checkinterval');
        if ($interval <= 0) {
            $interval = 5 * MINSECS;
        }
        // A little slack, so a check-up due "in 5 minutes" is not pushed to the 6th by cron jitter.
        if ($now - (int)$state->timechecked >= $interval - 30) {
            $problems = (new health(null, $now))->evaluate();
            $oldproblems = $state->problems;
            state::record($state, $problems, $now);
            story::after_checkup($state, $oldproblems, $problems, $now);
            mtrace('Site pet check-up: ' . count($problems) . ' problem(s), worst severity ' . $state->severity . '.');
            $sent = notifier::maybe_notify($state, $previous, $now);
            if ($sent) {
                mtrace("Notified {$sent} administrator(s) that the site pet is ill.");
            }
        }
        state::save($state);
    }
}
