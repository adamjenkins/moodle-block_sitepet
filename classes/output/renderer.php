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

namespace block_sitepet\output;

/**
 * Renderer for the site pet block.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderer extends \plugin_renderer_base {
    /**
     * Render the pet: the skin draws the SVG, the pet template wraps it with text and the problem list.
     *
     * @param pet $pet the pet
     * @return string HTML
     */
    public function render_pet(pet $pet): string {
        $data = $pet->export_for_template($this);
        $skincontext = $data->skin + ['domid' => $data->domid, 'alttext' => $data->alttext];
        try {
            $data->skinhtml = $this->render_from_template('block_sitepet/skins/' . $pet->get_skin(), $skincontext);
        } catch (\moodle_exception $e) {
            // An unknown skin name: fall back to the default pet.
            $data->skinhtml = $this->render_from_template('block_sitepet/skins/default', $skincontext);
        }
        return $this->render_from_template('block_sitepet/pet', $data);
    }
}
