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
 * Privacy subsystem implementation for block_sitepet.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_sitepet\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

/**
 * Declares the one outside system the plugin contacts; it stores no personal data.
 *
 * The pet's state is site-level (plugin config). Notifications to administrators go through the core
 * Message API, which owns and exports that data. The release watch (\block_sitepet\local\releasewatch::run())
 * sends GitHub one GET request to api.github.com/repos/moodle/moodle/git/matching-refs/tags/v(branch). with
 * only the headers Accept and User-Agent "Moodle block_sitepet". The User-Agent is set explicitly, so core's
 * MoodleBot user agent, which carries the site address, is not sent. No user data, site address or other site
 * data is sent, so the request methods below have nothing to find, export or delete. They are there because
 * a metadata provider that lists an item must also be a request provider (manager::component_is_compliant()).
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the outside location the release watch contacts.
     *
     * @param collection $collection the collection to add to
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link(
            'github',
            [
                'repository' => 'privacy:metadata:github:repository',
                'branch' => 'privacy:metadata:github:branch',
                'useragent' => 'privacy:metadata:github:useragent',
            ],
            'privacy:metadata:github'
        );
        return $collection;
    }

    /**
     * No contexts hold personal data from this plugin.
     *
     * @param int $userid the user
     * @return contextlist an empty list
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        return new contextlist();
    }

    /**
     * No users have personal data from this plugin.
     *
     * @param userlist $userlist the list to fill (left empty)
     */
    public static function get_users_in_context(userlist $userlist): void {
    }

    /**
     * Nothing to export.
     *
     * @param approved_contextlist $contextlist the approved contexts
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
    }

    /**
     * Nothing to delete.
     *
     * @param \context $context the context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
    }

    /**
     * Nothing to delete.
     *
     * @param approved_contextlist $contextlist the approved contexts
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
    }

    /**
     * Nothing to delete.
     *
     * @param approved_userlist $userlist the approved users
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
    }
}
