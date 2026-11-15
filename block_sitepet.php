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
 * Site pet block: a virtual pet that reflects the health of the site.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Site pet block class.
 */
class block_sitepet extends block_base {
    /**
     * Set the block title.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_sitepet');
    }

    /**
     * The block has site-wide settings.
     *
     * @return bool
     */
    public function has_config() {
        return true;
    }

    /**
     * The Dashboard and the site home.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['all' => false, 'site-index' => true, 'my' => true];
    }

    /**
     * One pet per page is plenty.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * Build the block content. Cheap: it reads the stored state and two config values.
     *
     * Users without block/sitepet:view get empty content, which hides the block.
     *
     * @return stdClass
     */
    public function get_content() {
        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        if (!has_capability('block/sitepet:view', \core\context\system::instance())) {
            return $this->content;
        }

        $now = time();
        $pet = new \block_sitepet\output\pet(
            \block_sitepet\local\state::load(),
            \block_sitepet\local\health::live_problems($now),
            $now
        );
        $this->content->text = $this->page->get_renderer('block_sitepet')->render($pet);
        return $this->content;
    }
}
