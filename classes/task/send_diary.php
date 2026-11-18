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

use block_sitepet\local\settings;
use block_sitepet\local\state;
use block_sitepet\local\story;

/**
 * Sends the pet's weekly diary to site administrators.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_diary extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('tasksenddiary', 'block_sitepet');
    }

    /**
     * Run the task.
     */
    public function execute() {
        if (!settings::int('diary')) {
            mtrace('Site pet diary is switched off.');
            return;
        }
        $state = state::load();
        if (empty($state->timechecked)) {
            mtrace('Site pet has had no check-up yet: no diary.');
            return;
        }
        $sent = self::send($state, time());
        mtrace("Sent the site pet's diary to {$sent} administrator(s).");
    }

    /**
     * Send the diary to every site administrator.
     *
     * @param \stdClass $state state
     * @param int $now current time
     * @return int messages sent
     */
    public static function send(\stdClass $state, int $now): int {
        [$subject, $plain, $html] = story::diary($state, $now);
        $dashboard = (new \moodle_url('/my/'))->out(false);
        $sent = 0;
        foreach (get_admins() as $admin) {
            $message = new \core\message\message();
            $message->component = 'block_sitepet';
            $message->name = 'diary';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $admin;
            $message->subject = $subject;
            $message->fullmessage = $plain;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = $html;
            $message->smallmessage = $subject;
            $message->notification = 1;
            $message->contexturl = $dashboard;
            $message->contexturlname = get_string('notifycontexturlname', 'block_sitepet');
            if (message_send($message)) {
                $sent++;
            }
        }
        return $sent;
    }
}
