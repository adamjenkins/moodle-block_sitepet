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

namespace block_sitepet;

use block_sitepet\local\health;
use block_sitepet\local\state;

/**
 * Tests for the block output.
 *
 * @package    block_sitepet
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_sitepet
 * @covers     \block_sitepet\output\pet
 * @covers     \block_sitepet\output\renderer
 */
final class block_test extends \advanced_testcase {
    /**
     * Render the block's content for the current user.
     *
     * @return string
     */
    protected function render_block(): string {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sitepet/block_sitepet.php');
        $instance = $this->getDataGenerator()->create_block('sitepet', [
            'parentcontextid' => \core\context\system::instance()->id,
            'pagetypepattern' => 'site-index',
        ]);
        $page = new \moodle_page();
        $page->set_context(\core\context\system::instance());
        $page->set_url('/');
        $block = block_instance('sitepet', $instance, $page);
        return $block->get_content()->text;
    }

    /**
     * Cron fresh, debugging off, one stored check-up with no problems.
     */
    protected function make_healthy(): void {
        global $CFG;
        set_config('lastcronstart', time() - 30, 'tool_task');
        set_config('lastcroninterval', 60, 'tool_task');
        $CFG->debugdeveloper = false;
        $state = state::fresh();
        state::record($state, [], time() - 60);
        state::save($state);
    }

    /**
     * A healthy site shows a happy pet with its hat.
     */
    public function test_happy_pet(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->make_healthy();

        $html = $this->render_block();
        $this->assertStringContainsString('data-condition="happy"', $html);
        $this->assertStringContainsString('Byte is happy.', $html);
        $this->assertStringContainsString('under a little party hat', $html);
        $this->assertStringContainsString('class="sp-hat"', $html);
        $this->assertStringNotContainsString('<details', $html);
        $this->assertStringContainsString('Last check-up 1 min ago', $html);
        $this->assertStringContainsString('0 days', $html);
    }

    /**
     * A check-up under a minute old reads "just now", and a one-day streak is singular.
     */
    public function test_just_checked_and_one_day_streak(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->make_healthy();
        $state = state::load();
        $state->timechecked = time();
        $state->streak = 1;
        state::save($state);

        $html = $this->render_block();
        $this->assertStringContainsString('Last check-up just now', $html);
        $this->assertStringNotContainsString('now ago', $html);
        $this->assertStringContainsString('1 day<', $html);
    }

    /**
     * Stopping cron and enabling debugging show at once (no task run needed), with fix links.
     */
    public function test_stopped_cron_and_debugging_show_live(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->make_healthy();
        set_config('lastcronstart', time() - 2 * HOURSECS, 'tool_task');
        $CFG->debugdeveloper = true;
        $CFG->debugdisplay = 0;

        $html = $this->render_block();
        $this->assertStringContainsString('data-condition="hungry"', $html);
        $this->assertStringContainsString('Byte is hungry.', $html);
        $this->assertStringContainsString('Cron last ran 2 hours ago', $html);
        $this->assertStringContainsString('/admin/tool/task/scheduledtasks.php', $html);
        $this->assertStringContainsString('Developer debugging is on', $html);
        $this->assertStringContainsString('/admin/settings.php?section=debugging', $html);
        $this->assertStringContainsString('Dizzy', $html);
        $this->assertStringContainsString('Show what is wrong (2)', $html);
    }

    /**
     * Stored problems are listed with links to where they are fixed; HTML in names is escaped.
     */
    public function test_stored_problems_are_listed_and_escaped(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->make_healthy();
        $state = state::load();
        state::record($state, [['condition' => 'cold', 'severity' => health::SEV_MODERATE, 'source' => 'x_check',
            'input' => 'security', 'stringid' => 'checksecurity', 'a' => '<b>Bold</b> check',
            'url' => '/report/security/index.php?detail=x_check']], time());
        state::save($state);

        $html = $this->render_block();
        $this->assertStringContainsString('Byte has a cold.', $html);
        $this->assertStringContainsString('report/security/index.php?detail=x_check', $html);
        $this->assertStringContainsString('&lt;b&gt;Bold&lt;/b&gt; check', $html);
        $this->assertStringNotContainsString('<b>Bold</b>', $html);
    }

    /**
     * Users without block/sitepet:view see nothing, so the block is hidden.
     */
    public function test_hidden_from_non_admins(): void {
        $this->resetAfterTest();
        $this->make_healthy();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame('', $this->render_block());
    }

    /**
     * Before the first check-up the pet waits.
     */
    public function test_waiting_before_first_checkup(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('lastcronstart', time(), 'tool_task');
        $CFG->debugdeveloper = false;

        $html = $this->render_block();
        $this->assertStringContainsString('Byte is waiting for a check-up.', $html);
        $this->assertStringContainsString('Waiting for the first check-up', $html);
    }
}
