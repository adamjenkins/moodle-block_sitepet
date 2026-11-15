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
            'core_riskxss' => ['security', result::CRITICAL],
            'core_cachejs' => ['performance', result::WARNING],
        ]), $now);
        $problems = $health->evaluate();

        $this->assertCount(4, $problems);
        [$main, $severity, $others] = health::summarise($problems);
        $this->assertSame('bedridden', $main);
        $this->assertSame(health::SEV_CRITICAL, $severity);
        $this->assertSame(['cold', 'dizzy', 'tired'], $others);

        $sorted = health::sort($problems);
        $this->assertSame('core_riskxss', $sorted[0]['source']);
        $this->assertSame('/report/security/index.php?detail=core_riskxss', $sorted[0]['url']);
        $this->assertSame('tired', end($sorted)['condition']);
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
     * A newer Moodle release names the newest version in the problem text.
     */
    public function test_core_update_problem(): void {
        $this->assertNull(health::core_update_problem([]));
        $updates = [
            (object)['version' => 2026100800.00, 'release' => '5.3.1 (Build: 20261008)'],
            (object)['version' => 2026101500.00, 'release' => '5.3.2 (Build: 20261015)'],
        ];
        $problem = health::core_update_problem($updates);
        $this->assertSame('grumpy', $problem['condition']);
        $this->assertSame('5.3.2 (Build: 20261015)', $problem['a']);
        $text = get_string('problem_coreupdate', 'block_sitepet', $problem['a']);
        $this->assertSame('A newer Moodle release is available: 5.3.2 (Build: 20261015)', $text);
    }
}
