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
 * Site settings.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configtext(
        'block_sitepet/petname',
        new lang_string('petname', 'block_sitepet'),
        new lang_string('petname_desc', 'block_sitepet'),
        get_string('defaultpetname', 'block_sitepet'),
        PARAM_TEXT,
        30
    ));

    $settings->add(new admin_setting_heading(
        'block_sitepet/inputsheading',
        new lang_string('inputsheading', 'block_sitepet'),
        ''
    ));

    $choices = [];
    foreach (\block_sitepet\local\health::INPUTS as $input) {
        $choices[$input] = new lang_string('input_' . $input, 'block_sitepet');
    }
    $settings->add(new admin_setting_configmulticheckbox(
        'block_sitepet/inputs',
        new lang_string('inputs', 'block_sitepet'),
        new lang_string('inputs_desc', 'block_sitepet'),
        array_fill_keys(\block_sitepet\local\health::INPUTS, 1),
        $choices
    ));

    $settings->add(new admin_setting_heading(
        'block_sitepet/activechecksheading',
        new lang_string('activechecksheading', 'block_sitepet'),
        new lang_string('activechecksheading_desc', 'block_sitepet')
    ));
    foreach (['security', 'status', 'performance'] as $checktype) {
        $settings->add(new \block_sitepet\admin\setting_activechecks($checktype));
    }

    $settings->add(new admin_setting_configduration(
        'block_sitepet/checkinterval',
        new lang_string('checkinterval', 'block_sitepet'),
        new lang_string('checkinterval_desc', 'block_sitepet'),
        5 * MINSECS,
        MINSECS
    ));

    $settings->add(new admin_setting_heading(
        'block_sitepet/thresholdsheading',
        new lang_string('thresholdsheading', 'block_sitepet'),
        ''
    ));

    $settings->add(new admin_setting_configduration(
        'block_sitepet/cronhungry',
        new lang_string('cronhungry', 'block_sitepet'),
        new lang_string('cronhungry_desc', 'block_sitepet'),
        10 * MINSECS,
        MINSECS
    ));

    $settings->add(new admin_setting_configduration(
        'block_sitepet/cronstarving',
        new lang_string('cronstarving', 'block_sitepet'),
        new lang_string('cronstarving_desc', 'block_sitepet'),
        6 * HOURSECS,
        HOURSECS
    ));

    $settings->add(new admin_setting_configtext(
        'block_sitepet/diskfreemin',
        new lang_string('diskfreemin', 'block_sitepet'),
        new lang_string('diskfreemin_desc', 'block_sitepet'),
        10,
        PARAM_INT,
        4
    ));

    $settings->add(new admin_setting_configtext(
        'block_sitepet/logmaxrows',
        new lang_string('logmaxrows', 'block_sitepet'),
        new lang_string('logmaxrows_desc', 'block_sitepet'),
        10000000,
        PARAM_INT,
        12
    ));

    $settings->add(new admin_setting_heading(
        'block_sitepet/growthheading',
        new lang_string('growthheading', 'block_sitepet'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'block_sitepet/growdays',
        new lang_string('growdays', 'block_sitepet'),
        new lang_string('growdays_desc', 'block_sitepet'),
        3,
        PARAM_INT,
        4
    ));

    $settings->add(new admin_setting_configtext(
        'block_sitepet/shrinkdays',
        new lang_string('shrinkdays', 'block_sitepet'),
        new lang_string('shrinkdays_desc', 'block_sitepet'),
        3,
        PARAM_INT,
        4
    ));

    $settings->add(new admin_setting_heading(
        'block_sitepet/notifyheading',
        new lang_string('notifyheading', 'block_sitepet'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'block_sitepet/notify',
        new lang_string('notify', 'block_sitepet'),
        new lang_string('notify_desc', 'block_sitepet'),
        1
    ));

    $settings->add(new admin_setting_configduration(
        'block_sitepet/notifythrottle',
        new lang_string('notifythrottle', 'block_sitepet'),
        new lang_string('notifythrottle_desc', 'block_sitepet'),
        DAYSECS,
        HOURSECS
    ));

    $settings->add(new admin_setting_configcheckbox(
        'block_sitepet/diary',
        new lang_string('diary', 'block_sitepet'),
        new lang_string('diary_desc', 'block_sitepet'),
        1
    ));

    $settings->add(new admin_setting_heading(
        'block_sitepet/releasewatchheading',
        new lang_string('releasewatchheading', 'block_sitepet'),
        // The outcome of the last check, so an administrator can see the watch is working (or why it is not).
        \block_sitepet\local\releasewatch::status_text()
    ));

    $choices = [];
    foreach (\block_sitepet\local\releasewatch::FREQUENCIES as $seconds) {
        $choices[$seconds] = $seconds ? format_time($seconds) : new lang_string('never');
    }
    $settings->add(new admin_setting_configselect(
        'block_sitepet/releasewatchfrequency',
        new lang_string('releasewatchfrequency', 'block_sitepet'),
        new lang_string('releasewatchfrequency_desc', 'block_sitepet', \block_sitepet\local\releasewatch::MAX_REQUESTS_PER_HOUR),
        \block_sitepet\local\releasewatch::DEFAULT_FREQUENCY,
        $choices
    ));

    $settings->add(new admin_setting_heading(
        'block_sitepet/personalityheading',
        new lang_string('personalityheading', 'block_sitepet'),
        ''
    ));

    $settings->add(new admin_setting_configselect(
        'block_sitepet/hemisphere',
        new lang_string('hemisphere', 'block_sitepet'),
        new lang_string('hemisphere_desc', 'block_sitepet'),
        'north',
        [
            'north' => new lang_string('hemisphere_north', 'block_sitepet'),
            'south' => new lang_string('hemisphere_south', 'block_sitepet'),
            'none' => new lang_string('hemisphere_none', 'block_sitepet'),
        ]
    ));
}
