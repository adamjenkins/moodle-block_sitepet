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

/**
 * Scheduled tasks.
 *
 * The task runs on every cron run: each run is one "feed". The full health
 * check-up inside it only runs every few minutes (setting checkinterval).
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => '\block_sitepet\task\check_health',
        'blocking' => 0,
        'minute' => '*',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // The weekly diary to administrators, Monday morning.
        'classname' => '\block_sitepet\task\send_diary',
        'blocking' => 0,
        'minute' => 'R',
        'hour' => '8',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '1',
    ],
    [
        // New Moodle releases on GitHub. The task runs often; the frequency setting and a cap of
        // 30 requests an hour decide whether GitHub is actually asked.
        'classname' => '\\block_sitepet\\task\\watch_releases',
        'blocking' => 0,
        'minute' => '*/5',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
];
