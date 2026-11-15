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
 * Tells site administrators when the pet falls ill ("Your Moodle is feeling poorly").
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notifier {
    /**
     * Send the notification if the pet has just become ill and the throttle allows it.
     *
     * @param \stdClass $state state after the check-up (lastnotified is updated on send)
     * @param int $previousseverity severity before the check-up
     * @param int $now current time
     * @return int number of administrators notified
     */
    public static function maybe_notify(\stdClass $state, int $previousseverity, int $now): int {
        if (!settings::int('notify')) {
            return 0;
        }
        if ($state->severity < health::SEV_SERIOUS || $previousseverity >= health::SEV_SERIOUS) {
            return 0;
        }
        $throttle = settings::int('notifythrottle');
        if ($throttle <= 0) {
            $throttle = DAYSECS;
        }
        if ($state->lastnotified && $now - $state->lastnotified < $throttle) {
            return 0;
        }

        $sent = 0;
        foreach (get_admins() as $admin) {
            if (self::send($admin, $state)) {
                $sent++;
            }
        }
        $state->lastnotified = $now;
        return $sent;
    }

    /**
     * Send one message.
     *
     * @param \stdClass $admin recipient
     * @param \stdClass $state state
     * @return bool sent
     */
    protected static function send(\stdClass $admin, \stdClass $state): bool {
        $petname = self::pet_name();
        $lines = [];
        $items = [];
        foreach ($state->problems as $problem) {
            if ($problem['severity'] < health::SEV_MODERATE) {
                continue;
            }
            $text = self::problem_text($problem);
            $url = (new \moodle_url($problem['url']))->out(false);
            $lines[] = '- ' . $text . ': ' . $url;
            $items[] = \html_writer::tag('li', \html_writer::link($url, s($text)));
        }
        $dashboard = new \moodle_url('/my/');
        $a = (object)['name' => $petname, 'problems' => implode("\n", $lines), 'url' => $dashboard->out(false)];

        $message = new \core\message\message();
        $message->component = 'block_sitepet';
        $message->name = 'petill';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $admin;
        $message->subject = get_string('notifysubject', 'block_sitepet', $petname);
        $message->fullmessage = get_string('notifybody', 'block_sitepet', $a);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = \html_writer::tag('p', s(get_string('notifyintro', 'block_sitepet', $petname))) .
            \html_writer::tag('ul', implode('', $items));
        $message->smallmessage = get_string('notifysubject', 'block_sitepet', $petname);
        $message->notification = 1;
        $message->contexturl = $dashboard->out(false);
        $message->contexturlname = get_string('notifycontexturlname', 'block_sitepet');
        return (bool)message_send($message);
    }

    /**
     * Plain-text description of a problem.
     *
     * @param array $problem problem
     * @return string
     */
    public static function problem_text(array $problem): string {
        $a = $problem['a'] ?? '';
        if (($problem['stringid'] ?? '') === 'cronstale') {
            $a = format_time(time() - (int)($problem['time'] ?? 0));
        }
        return get_string('problem_' . $problem['stringid'], 'block_sitepet', $a);
    }

    /**
     * The configured pet name.
     *
     * @return string plain text
     */
    public static function pet_name(): string {
        $name = trim((string)get_config('block_sitepet', 'petname'));
        return $name === '' ? get_string('defaultpetname', 'block_sitepet') : $name;
    }
}
