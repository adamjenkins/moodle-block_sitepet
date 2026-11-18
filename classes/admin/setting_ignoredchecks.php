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

namespace block_sitepet\admin;

use block_sitepet\local\health;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/adminlib.php');

/**
 * One report's checks (security, status or performance) as a collapsible list: ticked checks are ignored by the pet.
 *
 * Stored as a comma-separated list of check refs in block_sitepet/ignored<type>.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_ignoredchecks extends \admin_setting_configmulticheckbox {
    /** @var string check type: one of \core\check\manager::TYPES */
    protected $checktype;

    /**
     * Constructor.
     *
     * @param string $type check type (security, status, performance)
     */
    public function __construct(string $type) {
        $this->checktype = $type;
        parent::__construct(
            'block_sitepet/ignored' . $type,
            new \lang_string('ignored_' . $type, 'block_sitepet'),
            new \lang_string('ignored_desc', 'block_sitepet'),
            array_fill_keys(health::default_ignored($type), 1),
            function () use ($type) {
                return self::check_choices($type);
            }
        );
    }

    /**
     * Every check of a type, ref => name, except the ones the pet replaces with its own direct checks.
     *
     * @param string $type check type
     * @return string[]
     */
    public static function check_choices(string $type): array {
        $choices = [];
        foreach (\core\check\manager::get_checks($type) as $check) {
            $ref = $check->get_ref();
            if (in_array($ref, health::DIRECT_REFS)) {
                continue;
            }
            $choices[$ref] = $check->get_name();
        }
        \core_collator::asort($choices);
        return $choices;
    }

    /**
     * The list inside a collapsible section whose summary counts the ignored checks.
     *
     * @param array $data checked refs (ref => 1)
     * @param string $query admin search query
     * @return string HTML
     */
    public function output_html($data, $query = '') {
        if ($data === null) {
            // Never saved: show the defaults the pet is already using (health::ignored_checks()).
            $data = $this->get_defaultsetting();
        }
        $html = parent::output_html($data, $query);
        if ($html === '') {
            return '';
        }
        $ignored = count(array_intersect_key((array)$data, $this->choices));
        $summary = get_string('ignored_summary', 'block_sitepet', (object)[
            'report' => get_string('ignored_' . $this->checktype, 'block_sitepet'),
            'ignored' => $ignored,
            'total' => count($this->choices),
        ]);
        // Open while searching, so a match is not hidden.
        $attributes = ['class' => 'block_sitepet-ignoredchecks mb-3'];
        if ($query !== '') {
            $attributes['open'] = 'open';
        }
        return \html_writer::tag(
            'details',
            \html_writer::tag('summary', s($summary), ['class' => 'h5 mb-2']) . $html,
            $attributes
        );
    }
}
