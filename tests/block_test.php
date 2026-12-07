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
        // Midday, no seasons: so the time of day and the month change nothing in these tests.
        $offset = 12 - (int)gmdate('G');
        $this->setTimezone($offset === 0 ? 'UTC' : 'Etc/GMT' . ($offset > 0 ? '-' : '+') . abs($offset));
        set_config('hemisphere', 'none', 'block_sitepet');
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
        // Personality: an easy-going pet making small talk.
        $this->assertStringContainsString('block_sitepet-trait--easygoing', $html);
        $this->assertStringContainsString('Easy-going', $html);
        $this->assertStringContainsString('block_sitepet-speech', $html);
    }

    /**
     * Each problem comes with a plain-words explanation.
     */
    public function test_problems_are_explained(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->make_healthy();
        $state = state::load();
        state::record($state, [['condition' => 'cold', 'severity' => health::SEV_MODERATE, 'source' => 'core_cookiesecure',
            'input' => 'security', 'stringid' => 'checksecurity', 'a' => 'Secure cookies',
            'url' => '/report/security/index.php?detail=core_cookiesecure']], time());
        state::save($state);
        $html = $this->render_block();
        $this->assertStringContainsString('block_sitepet-explain', $html);
        $this->assertStringContainsString('Without secure cookies, the login cookie can travel over plain HTTP', $html);
        // Small talk never claims that all is well while a problem is listed, whatever the day.
        $this->assertStringContainsString('lick me', $html);
        $this->assertStringNotContainsString('All quiet', $html);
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
     * One point release behind: a dancing pet in the first week, a sad one with a tear after it; two behind names the
     * count after a save and load. A condition from an older version is skipped.
     */
    public function test_excited_sad_and_behind_releases(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->make_healthy();
        $updates = [
            (object)['version' => 2026042006.00, 'release' => '5.2.6'],
            (object)['version' => 2026042007.00, 'release' => '5.2.7'],
        ];

        $state = state::load();
        state::record($state, [health::core_update_problem($updates, 2026042006.00)], time());
        state::save($state);
        $html = $this->render_block();
        $this->assertStringContainsString('Byte is dancing: &quot;Update time, update time, update time!&quot;', $html);
        $this->assertStringContainsString('sp-note', $html);
        $this->assertStringContainsString('A newer release of this Moodle version is out: 5.2.7. Update time!', $html);

        $state = state::load();
        $problem = health::core_update_problem($updates, 2026042006.00, time(), time() - 9 * DAYSECS);
        state::record($state, [$problem], time());
        state::save($state);
        $html = $this->render_block();
        $this->assertStringContainsString('Byte is sad: &quot;I was so excited about you updating last week', $html);
        $this->assertStringContainsString('sp-tear', $html);
        $this->assertStringContainsString('has waited 9 days for an update: 5.2.7', $html);

        $state = state::load();
        state::record($state, [['condition' => 'lonely', 'severity' => health::SEV_MINOR, 'source' => 'upgrades',
            'input' => 'upgrades', 'stringid' => 'coreupdate', 'a' => '5.2.7', 'url' => '/admin/index.php']], time());
        state::save($state);
        $this->assertStringContainsString('Byte is happy.', $this->render_block());

        $state = state::load();
        state::record($state, [health::core_update_problem($updates, 2026042005.00)], time());
        state::save($state);
        $html = $this->render_block();
        $this->assertStringContainsString('Byte is grumpy.', $html);
        $this->assertStringContainsString('This site is 2 point releases behind on its Moodle version; the newest is 5.2.7', $html);
    }

    /**
     * A check unticked (made inactive) after the last check-up drops out of the block at once.
     */
    public function test_ignored_check_drops_out_at_once(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->make_healthy();
        $state = state::load();
        state::record($state, [['condition' => 'cold', 'severity' => health::SEV_MODERATE, 'source' => 'core_cookiesecure',
            'input' => 'security', 'stringid' => 'checksecurity', 'a' => 'Secure cookies',
            'url' => '/report/security/index.php?detail=core_cookiesecure']], time());
        state::save($state);
        $this->assertStringContainsString('Byte has a cold.', $this->render_block());

        set_config('ignoredsecurity', 'core_riskbackup,core_cookiesecure', 'block_sitepet');
        $this->assertStringContainsString('Byte is happy.', $this->render_block());
    }

    /**
     * A new release on the site's branch is announced above the pet, with a link to its release notes.
     */
    public function test_new_release_is_announced(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->make_healthy();
        $CFG->branch = '503';
        $CFG->release = '5.3.1 (Build: 20261117)';
        set_config('releasewatch', json_encode(['branch' => '5.3', 'seen' => ['5.3.0', '5.3.1', '5.3.2'],
            'announce' => '5.3.2']), 'block_sitepet');

        $html = $this->render_block();
        $this->assertStringContainsString('block_sitepet-release', $html);
        $this->assertStringContainsString('Hey! Moodle 5.3.2 is out! You might want to upgrade.', $html);
        $this->assertStringContainsString('href="https://moodledev.io/general/releases/5.3/5.3.2"', $html);
        // A well pet dances instead of just being happy while a newer release waits.
        $this->assertStringContainsString('Byte is ready to get ahead of the game: Moodle 5.3.2 is out!', $html);
        $this->assertStringContainsString('data-condition="excited"', $html);
        $this->assertStringNotContainsString('Byte is happy.', $html);
        $this->assertStringNotContainsString('[[', $html);

        $CFG->release = '5.3.2 (Build: 20261207)';
        $html = $this->render_block();
        $this->assertStringNotContainsString('block_sitepet-release', $html);
        $this->assertStringContainsString('Byte is happy.', $html);
    }

    /**
     * When the GitHub checks keep failing, the block says so and links admins to the setting that turns them off.
     */
    public function test_failing_release_checks_are_shown(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->make_healthy();
        $CFG->branch = '503';
        set_config('releasewatch', json_encode(['branch' => '5.3', 'lastcheck' => time(), 'lastresult' => 'unreachable',
            'lastdetail' => 'timed out', 'failures' => 2]), 'block_sitepet');
        $this->assertStringNotContainsString('block_sitepet-releasewarning', $this->render_block());

        set_config('releasewatch', json_encode(['branch' => '5.3', 'lastcheck' => time(), 'lastresult' => 'unreachable',
            'lastdetail' => 'timed out', 'failures' => 3]), 'block_sitepet');
        $html = $this->render_block();
        $this->assertStringContainsString('Byte can&#039;t check GitHub for new Moodle releases: the last 3 checks failed.', $html);
        $this->assertStringContainsString('section=blocksettingsitepet#admin-releasewatchfrequency', $html);
        $this->assertStringContainsString('Release check settings', $html);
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
