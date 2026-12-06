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

use block_sitepet\local\releasewatch;

/**
 * Asks GitHub for new Moodle releases on the site's branch, when a check is due.
 *
 * The task itself runs every few minutes; the setting "Check for new Moodle releases" decides how
 * often GitHub is actually asked, and releasewatch caps the requests at 30 an hour whatever the
 * task's schedule is set to.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class watch_releases extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskwatchreleases', 'block_sitepet');
    }

    /**
     * Run the task.
     */
    public function execute() {
        mtrace(releasewatch::run(time()));
    }
}
