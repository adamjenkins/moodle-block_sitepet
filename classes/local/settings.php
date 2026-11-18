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
 * Reads the plugin settings, with the settings.php defaults when a value was never stored.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings {
    /**
     * Defaults, matching settings.php.
     *
     * @return array
     */
    public static function defaults(): array {
        return [
            'checkinterval' => 5 * MINSECS,
            'cronhungry' => 10 * MINSECS,
            'cronstarving' => 6 * HOURSECS,
            'diskfreemin' => 10,
            'logmaxrows' => 10000000,
            'growdays' => 3,
            'shrinkdays' => 3,
            'notify' => 1,
            'diary' => 1,
            'notifythrottle' => DAYSECS,
        ];
    }

    /**
     * An integer setting.
     *
     * @param string $name setting name (a key of defaults())
     * @return int
     */
    public static function int(string $name): int {
        $value = get_config('block_sitepet', $name);
        if ($value === false || $value === '' || $value === null) {
            return (int)self::defaults()[$name];
        }
        return (int)$value;
    }
}
