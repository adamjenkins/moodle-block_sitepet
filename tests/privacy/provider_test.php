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

namespace block_sitepet\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\types\external_location;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\userlist;
use core_privacy\tests\provider_testcase;

/**
 * Tests for the privacy provider.
 *
 * @package    block_sitepet
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_sitepet\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * The release watch contacts api.github.com, so the provider declares GitHub as an external location, with
     * a summary and a description of each thing sent (it was a null provider that declared nothing).
     */
    public function test_metadata_declares_github(): void {
        $collection = provider::get_metadata(new collection('block_sitepet'));
        $items = $collection->get_collection();
        $this->assertCount(1, $items);
        $item = reset($items);
        $this->assertInstanceOf(external_location::class, $item);
        $this->assertSame('github', $item->get_name());
        $this->assertSame('privacy:metadata:github', $item->get_summary());
        $this->assertSame(['repository', 'branch', 'useragent'], array_keys($item->get_privacy_fields()));
        foreach (array_merge([$item->get_summary()], array_values($item->get_privacy_fields())) as $identifier) {
            $this->assertTrue(get_string_manager()->string_exists($identifier, 'block_sitepet'), $identifier);
        }
        $this->assertTrue((new \core_privacy\manager())->component_is_compliant('block_sitepet'));
    }

    /**
     * No personal data is stored, so there is nothing to find, export or delete.
     */
    public function test_no_user_data(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->assertCount(0, provider::get_contexts_for_userid($user->id));

        $userlist = new userlist(\context_system::instance(), 'block_sitepet');
        provider::get_users_in_context($userlist);
        $this->assertCount(0, $userlist);

        provider::export_user_data(new approved_contextlist($user, 'block_sitepet', [\context_system::instance()->id]));
        $this->assertFalse(\core_privacy\local\request\writer::with_context(\context_system::instance())->has_any_data());
    }
}
