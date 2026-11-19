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
use core\check\result;

/**
 * Tests for the health evaluator.
 *
 * @package    block_sitepet
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_sitepet\local\health
 */
final class health_test extends \advanced_testcase {
    /**
     * A site with cron running, debugging off and only passing checks.
     *
     * @param int $now current time
     */
    protected function make_healthy(int $now): void {
        global $CFG;
        set_config('lastcronstart', $now - 30, 'tool_task');
        set_config('lastcroninterval', 60, 'tool_task');
        $CFG->debug = 0;
        $CFG->debugdeveloper = false;
        $CFG->debugdisplay = 0;
        // Disk and log size depend on the machine running the tests.
        set_config('diskfreemin', 0, 'block_sitepet');
        set_config('logmaxrows', 0, 'block_sitepet');
    }

    /**
     * A check provider returning fixed results.
     *
     * @param array $statuses ref => [type, status]
     * @return callable
     */
    protected function provider(array $statuses): callable {
        return function () use ($statuses) {
            $results = [];
            foreach ($statuses as $ref => [$type, $status]) {
                $results[] = ['type' => $type, 'ref' => $ref, 'name' => 'Check ' . $ref, 'status' => $status,
                    'url' => '/report/' . $type . '/index.php?detail=' . $ref];
            }
            return $results;
        };
    }

    /**
     * A healthy site has no problems, so the pet is happy.
     */
    public function test_healthy_site_has_no_problems(): void {
        $this->resetAfterTest();
        $now = time();
        $this->make_healthy($now);

        $health = new health($this->provider([
            'core_passwordpolicy' => ['security', result::OK],
            'tool_task_maxfaildelay' => ['status', result::OK],
            'core_cachejs' => ['performance', result::OK],
        ]), $now);

        $this->assertSame([], $health->evaluate());
        $this->assertSame([null, health::SEV_NONE, []], health::summarise([]));
    }

    /**
     * Stopping cron makes the pet hungry, then starving.
     */
    public function test_cron_problem(): void {
        $this->resetAfterTest();
        $now = 1800000000;

        $this->assertNull(health::cron_problem($now - 60, 60, $now));

        $hungry = health::cron_problem($now - 20 * MINSECS, 60, $now);
        $this->assertSame('hungry', $hungry['condition']);
        $this->assertSame(health::SEV_MODERATE, $hungry['severity']);
        $this->assertSame('cronstale', $hungry['stringid']);
        $this->assertSame('/admin/tool/task/scheduledtasks.php', $hungry['url']);

        $starving = health::cron_problem($now - 7 * HOURSECS, 60, $now);
        $this->assertSame('starving', $starving['condition']);
        $this->assertSame(health::SEV_CRITICAL, $starving['severity']);

        $never = health::cron_problem(0, 0, $now);
        $this->assertSame('starving', $never['condition']);
        $this->assertSame('cronnever', $never['stringid']);

        $rare = health::cron_problem($now - 60, HOURSECS, $now);
        $this->assertSame('hungry', $rare['condition']);
        $this->assertSame(health::SEV_MINOR, $rare['severity']);

        // Thresholds are configurable.
        set_config('cronhungry', 30 * MINSECS, 'block_sitepet');
        $this->assertNull(health::cron_problem($now - 20 * MINSECS, 60, $now));
    }

    /**
     * Developer debugging makes the pet dizzy; displaying messages too makes it worse.
     */
    public function test_debugging_problem(): void {
        global $CFG;
        $this->resetAfterTest();

        $CFG->debugdeveloper = false;
        $this->assertNull(health::debugging_problem());

        $CFG->debugdeveloper = true;
        $CFG->debugdisplay = 0;
        $problem = health::debugging_problem();
        $this->assertSame('dizzy', $problem['condition']);
        $this->assertSame(health::SEV_MODERATE, $problem['severity']);
        $this->assertSame('/admin/settings.php?section=debugging', $problem['url']);

        $CFG->debugdisplay = 1;
        $this->assertSame(health::SEV_SERIOUS, health::debugging_problem()['severity']);
    }

    /**
     * Check API results map to conditions.
     */
    public function test_map_check(): void {
        $this->assertSame(
            ['condition' => 'cold', 'severity' => health::SEV_MODERATE, 'input' => 'security'],
            health::map_check('security', 'core_embed', result::WARNING)
        );
        $this->assertSame(
            ['condition' => 'bedridden', 'severity' => health::SEV_CRITICAL, 'input' => 'security'],
            health::map_check('security', 'core_embed', result::CRITICAL)
        );
        $this->assertSame(
            ['condition' => 'tummyache', 'severity' => health::SEV_MINOR, 'input' => 'tasks'],
            health::map_check('status', 'tool_task_maxfaildelay', result::INFO)
        );
        $this->assertSame(
            ['condition' => 'tummyache', 'severity' => health::SEV_SERIOUS, 'input' => 'tasks'],
            health::map_check('status', 'tool_task_maxfaildelay', result::ERROR)
        );
        $this->assertSame(
            ['condition' => 'grumpy', 'severity' => health::SEV_MODERATE, 'input' => 'upgrades'],
            health::map_check('status', 'core_upgradecheck', result::WARNING)
        );
        $this->assertSame(
            ['condition' => 'tired', 'severity' => health::SEV_MODERATE, 'input' => 'performance'],
            health::map_check('performance', 'core_cachejs', result::ERROR)
        );
        $this->assertSame(
            ['condition' => 'cold', 'severity' => health::SEV_SERIOUS, 'input' => 'status'],
            health::map_check('status', 'core_antivirus', result::ERROR)
        );

        // Passing and informational results are not problems.
        $this->assertNull(health::map_check('security', 'core_embed', result::OK));
        $this->assertNull(health::map_check('security', 'core_embed', result::INFO));
        $this->assertNull(health::map_check('performance', 'core_cachejs', result::NA));

        // Cron and debugging have their own direct checks.
        $this->assertNull(health::map_check('status', 'tool_task_cronrunning', result::CRITICAL));
        $this->assertNull(health::map_check('performance', 'core_debugging', result::WARNING));
    }

    /**
     * The worst condition is shown, the others become indicators; each problem keeps its fix link.
     */
    public function test_evaluate_and_summarise(): void {
        global $CFG;
        $this->resetAfterTest();
        $now = time();
        $this->make_healthy($now);
        $CFG->debugdeveloper = true;

        $health = new health($this->provider([
            'core_passwordpolicy' => ['security', result::WARNING],
            'core_embed' => ['security', result::CRITICAL],
            'core_riskxss' => ['security', result::WARNING],
            'core_riskbackup' => ['security', result::WARNING],
            'core_cachejs' => ['performance', result::WARNING],
        ]), $now);
        $problems = $health->evaluate();

        // RISK_XSS and backup of user data are ignored by default, so they add no problem.
        $this->assertCount(4, $problems);
        $this->assertNotContains('core_riskbackup', array_column($problems, 'source'));
        [$main, $severity, $others] = health::summarise($problems);
        $this->assertSame('bedridden', $main);
        $this->assertSame(health::SEV_CRITICAL, $severity);
        $this->assertSame(['cold', 'dizzy', 'tired'], $others);

        $sorted = health::sort($problems);
        $this->assertSame('core_embed', $sorted[0]['source']);
        $this->assertSame('/report/security/index.php?detail=core_embed', $sorted[0]['url']);
        $this->assertNotContains('core_riskxss', array_column($problems, 'source'));
        $this->assertSame('tired', end($sorted)['condition']);
    }

    /**
     * Ignored checks: the defaults until a report's setting is saved, then exactly what the admin ticked.
     */
    public function test_ignored_checks(): void {
        $this->resetAfterTest();
        $now = time();
        $this->make_healthy($now);
        $provider = $this->provider([
            'core_riskbackup' => ['security', result::WARNING],
            'core_embed' => ['security', result::WARNING],
            'core_cachejs' => ['performance', result::WARNING],
        ]);

        $this->assertEqualsCanonicalizing(health::DEFAULT_IGNORED, health::ignored_checks());
        $problems = (new health($provider, $now))->evaluate();
        $this->assertEqualsCanonicalizing(['core_embed', 'core_cachejs'], array_column($problems, 'source'));

        // Saving the security list with nothing ticked counts every security check again.
        set_config('ignoredsecurity', '', 'block_sitepet');
        set_config('ignoredperformance', 'core_cachejs', 'block_sitepet');
        $this->assertSame(['core_cachejs'], health::ignored_checks());
        $problems = (new health($provider, $now))->evaluate();
        $this->assertEqualsCanonicalizing(['core_riskbackup', 'core_embed'], array_column($problems, 'source'));
    }

    /**
     * The setting lists each report's checks (without the ones the pet checks directly) in a collapsible section.
     */
    public function test_ignored_checks_setting(): void {
        global $CFG;
        $this->resetAfterTest();
        require_once($CFG->libdir . '/adminlib.php');

        $choices = \block_sitepet\admin\setting_activechecks::check_choices('security');
        $this->assertArrayHasKey('core_riskbackup', $choices);
        $this->assertArrayNotHasKey('core_debugging', \block_sitepet\admin\setting_activechecks::check_choices('performance'));

        $setting = new \block_sitepet\admin\setting_activechecks('security');
        $total = count($choices);
        $active = array_diff_key($choices, array_flip(health::DEFAULT_IGNORED));
        // Ticked means active: by default every check but the three that always warn.
        $this->assertSame(array_fill_keys(array_keys($active), 1), $setting->get_defaultsetting());
        unset_config('ignoredsecurity', 'block_sitepet');
        $this->assertNull($setting->get_setting());
        $html = $setting->output_html(null);
        $this->assertStringStartsWith('<details class="block_sitepet-activechecks mb-3">', $html);
        $this->assertStringContainsString('Security checks: ' . ($total - 3) . ' of ' . $total . ' active', $html);
        $this->assertStringContainsString('All except Administrators', $html);
        $this->assertStringContainsString('Security checks: 0 of', $setting->output_html([]));

        // Saving stores the unticked checks as the ignored list, as health::ignored_checks() reads it.
        $this->assertSame('', $setting->write_setting(['xxxxx' => 1] + array_fill_keys(array_keys($choices), 1)));
        $this->assertSame('', get_config('block_sitepet', 'ignoredsecurity'));
        $this->assertSame([], health::ignored_checks());
        $ticked = array_fill_keys(array_keys($choices), 1);
        unset($ticked['core_riskbackup']);
        $setting->write_setting($ticked);
        $this->assertSame('core_riskbackup', get_config('block_sitepet', 'ignoredsecurity'));
        $this->assertSame(['core_riskbackup'], health::ignored_checks());
        $this->assertSame($ticked, $setting->get_setting());
        // Applying the defaults (as on install) stores the three default-ignored checks.
        unset_config('ignoredsecurity', 'block_sitepet');
        $setting->write_setting($setting->get_defaultsetting());
        $this->assertEqualsCanonicalizing(health::DEFAULT_IGNORED, explode(',', get_config('block_sitepet', 'ignoredsecurity')));
    }

    /**
     * Inputs switched off in the settings are ignored, at check-up and render time.
     */
    public function test_inputs_setting(): void {
        global $CFG;
        $this->resetAfterTest();
        $now = time();
        $this->make_healthy($now);
        $CFG->debugdeveloper = true;
        set_config('lastcronstart', $now - DAYSECS, 'tool_task');
        set_config('inputs', 'security', 'block_sitepet');

        $health = new health($this->provider([
            'core_passwordpolicy' => ['security', result::WARNING],
            'core_cachejs' => ['performance', result::ERROR],
        ]), $now);
        $problems = $health->evaluate();
        $this->assertCount(1, $problems);
        $this->assertSame('cold', $problems[0]['condition']);
        $this->assertSame([], health::live_problems($now));

        set_config('inputs', 'cron,debugging', 'block_sitepet');
        $live = health::live_problems($now);
        $this->assertSame(['starving', 'dizzy'], array_column($live, 'condition'));
    }

    /**
     * The real checks run without errors and produce well-formed problems.
     */
    public function test_default_check_results(): void {
        $this->resetAfterTest();
        $results = health::default_check_results();
        $this->assertNotEmpty($results);
        foreach ($results as $result) {
            $this->assertContains($result['type'], ['security', 'status', 'performance']);
            $this->assertNotContains($result['ref'], health::DIRECT_REFS);
            $this->assertStringStartsWith('/', $result['url']);
        }
    }

    /**
     * One point release behind is excited (just seen), two is grumpy, three or more is a cold; the newest release is named.
     */
    public function test_core_update_problem(): void {
        $this->assertNull(health::core_update_problem([], 2026042004.00));
        $updates = [
            (object)['version' => 2026042005.00, 'release' => '5.2.5 (Build: 20261110)'],
            (object)['version' => 2026042006.00, 'release' => '5.2.6 (Build: 20261208)'],
            (object)['version' => 2026042007.00, 'release' => '5.2.7 (Build: 20270112)'],
        ];

        // On 5.2.6: one behind, just seen: excited.
        $problem = health::core_update_problem($updates, 2026042006.00);
        $expected = ['excited', health::SEV_MINOR, 'coreupdate'];
        $this->assertSame($expected, [$problem['condition'], $problem['severity'], $problem['stringid']]);
        $text = get_string('problem_coreupdate', 'block_sitepet', $problem['a']);
        $this->assertSame('A newer release of this Moodle version is out: 5.2.7 (Build: 20270112). Update time!', $text);

        // On 5.2.5+ (a weekly build): still two point releases behind, grumpy.
        $problem = health::core_update_problem($updates, 2026042005.02);
        $expected = ['grumpy', health::SEV_MODERATE, 'corebehind'];
        $this->assertSame($expected, [$problem['condition'], $problem['severity'], $problem['stringid']]);
        $text = get_string('problem_corebehind', 'block_sitepet', $problem['a']);
        $expected = 'This site is 2 point releases behind on its Moodle version; the newest is 5.2.7 (Build: 20270112)';
        $this->assertSame($expected, $text);

        // On 5.2.4 and on 5.2.1: three and six behind, a cold.
        $problem = health::core_update_problem($updates, 2026042004.00);
        $this->assertSame(['cold', health::SEV_SERIOUS, 3], [$problem['condition'], $problem['severity'], $problem['a']['behind']]);
        $problem = health::core_update_problem($updates, 2026042001.00);
        $this->assertSame(['cold', health::SEV_SERIOUS, 6], [$problem['condition'], $problem['severity'], $problem['a']['behind']]);

        // Only a newer weekly build of the same point release: excited too.
        $build = [(object)['version' => 2026042007.03, 'release' => '5.2.7+ (Build: 20270119)']];
        $this->assertSame(0, health::point_releases_behind($build, 2026042007.00));
        $this->assertSame('excited', health::core_update_problem($build, 2026042007.00)['condition']);
    }

    /**
     * One behind: excited for the first week after the pet first saw the release, sad after that.
     */
    public function test_core_update_problem_excited_then_sad(): void {
        $updates = [(object)['version' => 2026042006.00, 'release' => '5.2.6 (Build: 20261208)']];
        $seen = 1800000000;

        $problem = health::core_update_problem($updates, 2026042005.00, $seen + WEEKSECS - 1, $seen);
        $this->assertSame('excited', $problem['condition']);

        $problem = health::core_update_problem($updates, 2026042005.00, $seen + WEEKSECS, $seen);
        $expected = ['sad', health::SEV_MINOR, 'coreupdatewaiting', 7];
        $this->assertSame($expected, [$problem['condition'], $problem['severity'], $problem['stringid'], $problem['a']['days']]);

        $problem = health::core_update_problem($updates, 2026042005.00, $seen + 10 * DAYSECS + 5, $seen);
        $text = get_string('problem_coreupdatewaiting', 'block_sitepet', $problem['a']);
        $expected = 'A newer release of this Moodle version has waited 10 days for an update: 5.2.6 (Build: 20261208)';
        $this->assertSame($expected, $text);

        // Two behind stays grumpy however long the pet has known.
        $updates[] = (object)['version' => 2026042007.00, 'release' => '5.2.7'];
        $this->assertSame('grumpy', health::core_update_problem($updates, 2026042005.00, $seen + DAYSECS, $seen)['condition']);
    }

    /**
     * The pet remembers when it first saw a point release, and starts again for the next one.
     */
    public function test_release_first_seen(): void {
        $this->resetAfterTest();
        $this->assertSame(1000, health::release_first_seen(2026042006, 1000));
        $this->assertSame(1000, health::release_first_seen(2026042006, 5000));
        $this->assertSame(9000, health::release_first_seen(2026042007, 9000));
        $this->assertSame(9000, health::release_first_seen(2026042007, 12000));
    }

    /**
     * A new major version is not a problem for a site on the latest release of its own branch.
     */
    public function test_core_update_problem_ignores_other_branches(): void {
        $updates = [
            (object)['version' => 2026100500.00, 'release' => '5.3 (Build: 20261005)'],
            (object)['version' => 2026100501.00, 'release' => '5.3.1 (Build: 20261110)'],
        ];
        // On 5.2.5 (the newest 5.2), only 5.3 releases are available: no problem.
        $this->assertNull(health::core_update_problem($updates, 2026042005.00));

        // On 5.2.4 with 5.2.5 and 5.3.1 available, only the 5.2 point release counts: one behind, excited.
        $updates[] = (object)['version' => 2026042005.00, 'release' => '5.2.5 (Build: 20261110)'];
        $problem = health::core_update_problem($updates, 2026042004.00);
        $this->assertSame('excited', $problem['condition']);
        $this->assertSame('5.2.5 (Build: 20261110)', $problem['a']);
    }
}
