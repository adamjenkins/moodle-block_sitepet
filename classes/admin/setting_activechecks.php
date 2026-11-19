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
 * One report's checks (security, status or performance) as a collapsible list: ticked checks are active, unticked
 * ones are ignored by the pet.
 *
 * The form shows the active checks, but the value stored in block_sitepet/ignored<type> is still the comma-separated
 * list of ignored check refs (read by health::ignored_checks()). So a check that appears later, from a new plugin or
 * Moodle version, is active until an admin unticks it.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_activechecks extends \admin_setting_configmulticheckbox {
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
            new \lang_string('checks_' . $type, 'block_sitepet'),
            new \lang_string('activechecks_desc', 'block_sitepet'),
            null,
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
     * Turn a set of refs (ref => 1) into its opposite among the choices: active to ignored, or ignored to active.
     *
     * @param array $refs ref => 1
     * @return array ref => 1
     */
    protected function invert(array $refs): array {
        $this->load_choices();
        return array_fill_keys(array_keys(array_diff_key((array)$this->choices, array_filter($refs))), 1);
    }

    /**
     * The default, as the form shows it: every check is active except the ones ignored by default.
     *
     * @return array ref => 1
     */
    public function get_defaultsetting() {
        return $this->invert(array_fill_keys(health::default_ignored($this->checktype), 1));
    }

    /**
     * The active checks (ref => 1), worked out from the stored ignored list; null when never saved.
     *
     * @return array|null
     */
    public function get_setting() {
        $ignored = parent::get_setting();
        return $ignored === null ? null : $this->invert($ignored);
    }

    /**
     * Save the ticked (active) checks as the list of unticked (ignored) ones.
     *
     * @param array $data ticked refs (ref => 1)
     * @return string empty on success, else an error
     */
    public function write_setting($data) {
        if (!is_array($data)) {
            return '';
        }
        unset($data['xxxxx']);
        if (!$this->load_choices() || empty($this->choices)) {
            return '';
        }
        $ignored = array_keys($this->invert($data));
        return $this->config_write($this->name, implode(',', $ignored)) ? '' : get_string('errorsetting', 'admin');
    }

    /**
     * The list inside a collapsible section whose summary counts the active checks.
     *
     * @param array|null $data ticked (active) refs (ref => 1)
     * @param string $query admin search query
     * @return string HTML
     */
    public function output_html($data, $query = '') {
        global $OUTPUT;
        if (!$this->load_choices() || empty($this->choices)) {
            return '';
        }
        if ($data === null) {
            // Never saved: show the defaults the pet is already using (health::ignored_checks()).
            $data = $this->get_defaultsetting();
        }
        $options = [];
        foreach ($this->choices as $key => $name) {
            $options[] = ['key' => $key, 'checked' => !empty($data[$key]), 'label' => highlightfast($query, $name)];
        }
        $element = $OUTPUT->render_from_template('core_admin/setting_configmulticheckbox', (object)[
            'id' => $this->get_id(),
            'name' => $this->get_full_name(),
            'readonly' => $this->is_readonly(),
            'options' => $options,
            'hasoptions' => true,
        ]);
        // The default names the few checks left off, not the long list of active ones.
        $off = array_intersect_key($this->choices, array_flip(health::default_ignored($this->checktype)));
        $defaultinfo = $off ? get_string('activechecks_defaultexcept', 'block_sitepet', implode(', ', $off))
            : get_string('activechecks_defaultall', 'block_sitepet');
        $html = format_admin_setting($this, $this->visiblename, $element, $this->description, false, '', $defaultinfo, $query);

        $summary = get_string('activechecks_summary', 'block_sitepet', (object)[
            'report' => get_string('checks_' . $this->checktype, 'block_sitepet'),
            'active' => count(array_intersect_key(array_filter((array)$data), $this->choices)),
            'total' => count($this->choices),
        ]);
        // Open while searching, so a match is not hidden.
        $attributes = ['class' => 'block_sitepet-activechecks mb-3'];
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
