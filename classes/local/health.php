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

namespace block_sitepet\local;

use core\check\manager;
use core\check\result;

/**
 * Turns the site's health signals into pet "problems".
 *
 * A problem is an array with the keys:
 *  - condition: one of self::CONDITIONS (what the pet suffers from)
 *  - severity:  self::SEV_MINOR .. self::SEV_CRITICAL
 *  - source:    the input it came from ('cron', 'debugging', or a Check API ref)
 *  - input:     the input group (self::INPUTS) the setting "inputs" switches on and off
 *  - stringid:  lang string suffix, rendered as get_string('problem_' . stringid, ..., $a)
 *  - a:         the string's parameter (array or scalar, already plain text)
 *  - url:       local path of the admin page where it can be fixed
 *  - time:      for cron problems, the last cron start (so the age can be shown live)
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class health {
    /** @var int No problem. */
    const SEV_NONE = 0;
    /** @var int Worth a look some time. */
    const SEV_MINOR = 1;
    /** @var int Should be fixed soon. */
    const SEV_MODERATE = 2;
    /** @var int The pet is ill: admins get notified. */
    const SEV_SERIOUS = 3;
    /** @var int Fix it now. */
    const SEV_CRITICAL = 4;

    /** @var string[] Conditions, in tie-break order (first wins at equal severity). */
    const CONDITIONS = [
        'starving', 'bedridden', 'hungry', 'tummyache', 'cold', 'dizzy',
        'grumpy', 'sluggish', 'tired', 'fleas', 'sad', 'excited',
    ];

    /** @var string[] Input groups an admin can switch on and off. */
    const INPUTS = ['cron', 'tasks', 'security', 'status', 'debugging', 'upgrades', 'plugins', 'resources', 'performance'];

    /** @var string[] Check API refs this class replaces with its own direct checks. */
    const DIRECT_REFS = ['tool_task_cronrunning', 'core_debugging'];

    /**
     * @var string[] Security checks ignored until an admin says otherwise. Each warns on any normal site, so it would keep
     * the pet ill for ever: core_riskxss whenever any user holds an XSS-risk capability (every editing teacher does),
     * core_riskbackup whenever any role besides admin may back up user data, core_riskadmin lists the administrators.
     */
    const DEFAULT_IGNORED = ['core_riskadmin', 'core_riskbackup', 'core_riskxss'];

    /** @var callable|null Returns check results, see default_check_results(). */
    protected $checkprovider;

    /** @var int Evaluation time. */
    protected $now;

    /**
     * Constructor.
     *
     * @param callable|null $checkprovider returns the list default_check_results() returns (tests inject one)
     * @param int|null $now evaluation time
     */
    public function __construct(?callable $checkprovider = null, ?int $now = null) {
        $this->checkprovider = $checkprovider;
        $this->now = $now ?? time();
    }

    /**
     * The input groups switched on in the settings.
     *
     * @return string[]
     */
    public static function enabled_inputs(): array {
        $raw = get_config('block_sitepet', 'inputs');
        if ($raw === false || $raw === null) {
            return self::INPUTS;
        }
        $keys = array_filter(array_map('trim', explode(',', (string)$raw)));
        return array_values(array_intersect(self::INPUTS, $keys));
    }

    /**
     * The checks ignored by default for one check type.
     *
     * @param string $type check type (security, status, performance)
     * @return string[] check refs
     */
    public static function default_ignored(string $type): array {
        return $type === 'security' ? self::DEFAULT_IGNORED : [];
    }

    /**
     * The checks an admin has chosen to ignore (settings ignoredsecurity, ignoredstatus, ignoredperformance),
     * with the defaults for a type whose setting was never saved.
     *
     * @return string[] check refs
     */
    public static function ignored_checks(): array {
        $ignored = [];
        foreach (manager::TYPES as $type) {
            $raw = get_config('block_sitepet', 'ignored' . $type);
            if ($raw === false || $raw === null) {
                $refs = self::default_ignored($type);
            } else {
                $refs = array_filter(array_map('trim', explode(',', (string)$raw)));
            }
            $ignored = array_merge($ignored, $refs);
        }
        return array_values(array_unique($ignored));
    }

    /**
     * Run the full check-up. Expensive: only the scheduled task calls this.
     *
     * @return array[] problems
     */
    public function evaluate(): array {
        $inputs = self::enabled_inputs();
        $problems = [];

        if (in_array('cron', $inputs)) {
            $problem = self::cron_problem(
                (int)get_config('tool_task', 'lastcronstart'),
                (int)get_config('tool_task', 'lastcroninterval'),
                $this->now
            );
            if ($problem) {
                $problems[] = $problem;
            }
        }
        if (in_array('debugging', $inputs) && ($problem = self::debugging_problem())) {
            $problems[] = $problem;
        }
        if (in_array('upgrades', $inputs)) {
            $problems = array_merge($problems, $this->upgrade_problems());
        }
        if (in_array('plugins', $inputs) && ($problem = $this->plugin_update_problem())) {
            $problems[] = $problem;
        }
        if (in_array('resources', $inputs)) {
            $problems = array_merge($problems, $this->resource_problems());
        }
        $problems = array_merge($problems, $this->check_problems($inputs));

        return $problems;
    }

    /**
     * The problems cheap enough to recompute on every block render (cron and debugging).
     *
     * This is what makes a stopped cron visible: when cron stops, the scheduled task stops too.
     *
     * @param int $now current time
     * @return array[] problems
     */
    public static function live_problems(int $now): array {
        $inputs = self::enabled_inputs();
        $problems = [];
        if (in_array('cron', $inputs)) {
            $problem = self::cron_problem(
                (int)get_config('tool_task', 'lastcronstart'),
                (int)get_config('tool_task', 'lastcroninterval'),
                $now
            );
            if ($problem) {
                $problems[] = $problem;
            }
        }
        if (in_array('debugging', $inputs) && ($problem = self::debugging_problem())) {
            $problems[] = $problem;
        }
        return $problems;
    }

    /**
     * Hungry or starving when cron has not run recently (or runs too rarely).
     *
     * @param int $lastcron last cron start (0 = never)
     * @param int $lastinterval seconds between the last two cron starts
     * @param int $now current time
     * @return array|null problem
     */
    public static function cron_problem(int $lastcron, int $lastinterval, int $now): ?array {
        $hungry = settings::int('cronhungry');
        $starving = settings::int('cronstarving');
        $url = '/admin/tool/task/scheduledtasks.php';
        $base = ['source' => 'cron', 'input' => 'cron', 'url' => $url, 'time' => $lastcron];

        if ($lastcron <= 0) {
            return $base + ['condition' => 'starving', 'severity' => self::SEV_CRITICAL, 'stringid' => 'cronnever', 'a' => ''];
        }
        $age = $now - $lastcron;
        if ($age >= $starving) {
            return $base + ['condition' => 'starving', 'severity' => self::SEV_CRITICAL, 'stringid' => 'cronstale', 'a' => ''];
        }
        if ($age >= $hungry) {
            return $base + ['condition' => 'hungry', 'severity' => self::SEV_MODERATE, 'stringid' => 'cronstale', 'a' => ''];
        }
        if ($lastinterval >= $hungry) {
            return $base + ['condition' => 'hungry', 'severity' => self::SEV_MINOR, 'stringid' => 'croninfrequent',
                'a' => format_time($lastinterval)];
        }
        return null;
    }

    /**
     * Dizzy when developer debugging is on (worse when messages are displayed too).
     *
     * @return array|null problem
     */
    public static function debugging_problem(): ?array {
        global $CFG;
        if (empty($CFG->debugdeveloper)) {
            return null;
        }
        $display = !empty($CFG->debugdisplay);
        return [
            'condition' => 'dizzy',
            'severity' => $display ? self::SEV_SERIOUS : self::SEV_MODERATE,
            'source' => 'debugging',
            'input' => 'debugging',
            'stringid' => $display ? 'debuggingdisplay' : 'debugging',
            'a' => '',
            'url' => '/admin/settings.php?section=debugging',
        ];
    }

    /**
     * Grumpy when a core upgrade is pending; excited, sad, grumpy or a cold when newer point releases are out on the
     * site's Moodle branch (see core_update_problem()).
     *
     * @return array[] problems
     */
    protected function upgrade_problems(): array {
        global $CFG;
        $problems = [];
        $base = ['condition' => 'grumpy', 'source' => 'upgrades', 'input' => 'upgrades', 'url' => '/admin/index.php'];

        if (moodle_needs_upgrading()) {
            $problems[] = $base + ['severity' => self::SEV_SERIOUS, 'stringid' => 'upgradepending', 'a' => ''];
        }

        // Only read what the update checker already fetched: never call out to the network here.
        $checker = \core\update\checker::instance();
        if ($checker->enabled()) {
            $updates = $checker->get_update_info('core', [
                'minmaturity' => $CFG->updateminmaturity ?? MATURITY_STABLE,
                'notifybuilds' => !empty($CFG->updatenotifybuilds),
            ]);
            $current = (float)$CFG->version;
            $branch = self::same_branch($updates ?: [], $current);
            if ($branch) {
                $newest = end($branch);
                $firstseen = self::release_first_seen(
                    (int)floor((float)$newest->version),
                    $this->now,
                    (float)$newest->version
                );
                if ($problem = self::core_update_problem($branch, $current, $this->now, $firstseen)) {
                    $problems[] = $problem;
                }
            }
        }
        return $problems;
    }

    /**
     * The updates that belong to the site's own Moodle branch.
     *
     * Core version numbers start with the branch's branching date (YYYYMMDD, fixed for the whole branch), so an
     * update belongs to the site's branch when that prefix matches.
     *
     * @param \core\update\info[] $updates core updates
     * @param float $currentversion the site's core $version
     * @return \core\update\info[] updates on the same branch, in the given order
     */
    public static function same_branch(array $updates, float $currentversion): array {
        $branchdate = (int)floor($currentversion / 100);
        return array_values(array_filter($updates, function ($update) use ($branchdate) {
            return isset($update->version) && (int)floor((float)$update->version / 100) === $branchdate;
        }));
    }

    /**
     * When the pet first noticed a point release (YYYYMMDDRR), remembered in the plugin config.
     *
     * A different point release than the remembered one starts the count again from $now.
     *
     * The full version is kept too, so story::track_update() can tell when the site has installed it.
     *
     * @param int $point the release's version without the build decimals
     * @param int $now current time
     * @param float $version the full version seen (with build decimals)
     * @return int timestamp the pet first saw it
     */
    public static function release_first_seen(int $point, int $now, float $version = 0.0): int {
        $seen = json_decode((string)get_config('block_sitepet', 'releaseseen'), true);
        if (is_array($seen) && (int)($seen['point'] ?? 0) === $point && !empty($seen['time'])) {
            return (int)$seen['time'];
        }
        $record = ['point' => $point, 'version' => $version ?: (float)$point, 'time' => $now];
        set_config('releaseseen', json_encode($record), 'block_sitepet');
        return $now;
    }

    /**
     * How the pet feels about newer releases on the site's own Moodle branch.
     *
     * One point release behind (or only a newer weekly build): excited for the first week after the pet first saw it
     * ("update time!"), then sad that nobody updated. Two behind is grumpy, three or more is a cold.
     * A new major version (5.3 while the site runs the latest 5.2.x) is not a problem: the site still has every fix
     * for the branch it is on.
     *
     * @param \core\update\info[] $updates core updates from the update checker's cached data
     * @param float|null $currentversion the site's core $version; defaults to $CFG->version
     * @param int|null $now current time; defaults to time()
     * @param int|null $firstseen when the pet first saw the newest release; defaults to $now (just seen)
     * @return array|null problem naming the newest release on the same branch
     */
    public static function core_update_problem(
        array $updates,
        ?float $currentversion = null,
        ?int $now = null,
        ?int $firstseen = null
    ): ?array {
        global $CFG;
        $currentversion = $currentversion ?? (float)$CFG->version;
        $updates = self::same_branch($updates, $currentversion);
        if (empty($updates)) {
            return null;
        }
        $now = $now ?? time();
        $firstseen = $firstseen ?? $now;
        $newest = end($updates);
        $release = (string)($newest->release ?? $newest->version ?? '');
        $behind = self::point_releases_behind($updates, $currentversion);
        $problem = ['source' => 'upgrades', 'input' => 'upgrades', 'url' => '/admin/index.php'];
        if ($behind <= 1) {
            // One point release behind, or only a newer weekly build of the same release.
            $waited = max(0, $now - $firstseen);
            if ($waited < WEEKSECS) {
                return $problem + ['condition' => 'excited', 'severity' => self::SEV_MINOR,
                    'stringid' => 'coreupdate', 'a' => $release];
            }
            return $problem + ['condition' => 'sad', 'severity' => self::SEV_MINOR, 'stringid' => 'coreupdatewaiting',
                'a' => ['release' => $release, 'days' => (int)floor($waited / DAYSECS)]];
        }
        $a = ['release' => $release, 'behind' => $behind];
        if ($behind === 2) {
            return $problem + ['condition' => 'grumpy', 'severity' => self::SEV_MODERATE, 'stringid' => 'corebehind', 'a' => $a];
        }
        return $problem + ['condition' => 'cold', 'severity' => self::SEV_SERIOUS, 'stringid' => 'corebehind', 'a' => $a];
    }

    /**
     * How many point releases the site is behind the newest update on its branch.
     *
     * The two digits before the decimal point of a core $version count the branch's point releases
     * (YYYYMMDDRR.XX: 2026042005.00 is 5.2.5); a weekly build only raises the decimals.
     *
     * @param \core\update\info[] $updates updates on the site's branch
     * @param float $currentversion the site's core $version
     * @return int point releases behind (0 when only newer weekly builds exist)
     */
    public static function point_releases_behind(array $updates, float $currentversion): int {
        $current = (int)floor($currentversion) % 100;
        $behind = 0;
        foreach ($updates as $update) {
            $behind = max($behind, (int)floor((float)$update->version) % 100 - $current);
        }
        return $behind;
    }

    /**
     * Fleas when plugin updates are available.
     *
     * @return array|null problem
     */
    protected function plugin_update_problem(): ?array {
        $count = count(\core_plugin_manager::instance()->available_updates());
        if ($count === 0) {
            return null;
        }
        return [
            'condition' => 'fleas',
            'severity' => $count >= 5 ? self::SEV_MODERATE : self::SEV_MINOR,
            'source' => 'plugins',
            'input' => 'plugins',
            'stringid' => 'pluginupdates',
            'a' => $count,
            'url' => '/admin/plugins.php?updatesonly=1',
        ];
    }

    /**
     * Sluggish (and overweight) when the data root is nearly full or the standard log is huge.
     *
     * @return array[] problems
     */
    protected function resource_problems(): array {
        global $CFG, $DB;
        $problems = [];
        $base = ['condition' => 'sluggish', 'input' => 'resources'];

        $minpercent = settings::int('diskfreemin');
        if ($minpercent > 0 && function_exists('disk_free_space') && function_exists('disk_total_space')) {
            $free = @disk_free_space($CFG->dataroot);
            $total = @disk_total_space($CFG->dataroot);
            if ($free !== false && $total) {
                $percent = (int)floor($free * 100 / $total);
                if ($percent < $minpercent) {
                    $problems[] = $base + [
                        'severity' => $percent * 2 < $minpercent ? self::SEV_SERIOUS : self::SEV_MODERATE,
                        'source' => 'disk',
                        'stringid' => 'diskspace',
                        'a' => $percent,
                        'url' => '/admin/settings.php?section=cleanup',
                    ];
                }
            }
        }

        $maxrows = settings::int('logmaxrows');
        if ($maxrows > 0 && $DB->get_manager()->table_exists('logstore_standard_log')) {
            // MAX(id) - MIN(id) is an index lookup; COUNT(*) on a big log table is not.
            $range = $DB->get_record_sql('SELECT MIN(id) AS minid, MAX(id) AS maxid FROM {logstore_standard_log}');
            $rows = ($range && $range->maxid) ? (int)$range->maxid - (int)$range->minid + 1 : 0;
            if ($rows > $maxrows) {
                $problems[] = $base + [
                    'severity' => self::SEV_MINOR,
                    'source' => 'logstore',
                    'stringid' => 'logstore',
                    'a' => format_float($rows, 0),
                    'url' => '/admin/settings.php?section=logsettingstandard',
                ];
            }
        }
        return $problems;
    }

    /**
     * Problems from the Check API (security, status and performance reports).
     *
     * @param string[] $inputs enabled input groups
     * @return array[] problems
     */
    protected function check_problems(array $inputs): array {
        $results = $this->checkprovider ? call_user_func($this->checkprovider) : self::default_check_results();
        $ignored = self::ignored_checks();
        $problems = [];
        foreach ($results as $check) {
            if (in_array($check['ref'], $ignored)) {
                continue;
            }
            $mapped = self::map_check($check['type'], $check['ref'], $check['status']);
            if (!$mapped || !in_array($mapped['input'], $inputs)) {
                continue;
            }
            $problems[] = $mapped + [
                'source' => $check['ref'],
                'stringid' => 'check' . $check['type'],
                'a' => $check['name'],
                'url' => $check['url'],
            ];
        }
        return $problems;
    }

    /**
     * Map one check result to a condition.
     *
     * @param string $type check type (security, status, performance)
     * @param string $ref check ref
     * @param string $status result status
     * @return array|null with keys condition, severity, input; null when it is not a problem
     */
    public static function map_check(string $type, string $ref, string $status): ?array {
        if (in_array($ref, self::DIRECT_REFS)) {
            return null;
        }
        $levels = [result::WARNING => self::SEV_MODERATE, result::ERROR => self::SEV_SERIOUS,
            result::CRITICAL => self::SEV_CRITICAL];

        if (strpos($ref, 'tool_task_') === 0) {
            // Failed or stuck tasks. Intermittent failures (info) are a slight ache.
            $levels[result::INFO] = self::SEV_MINOR;
            return isset($levels[$status]) ?
                ['condition' => 'tummyache', 'severity' => $levels[$status], 'input' => 'tasks'] : null;
        }
        if ($ref === 'core_upgradecheck') {
            return isset($levels[$status]) ?
                ['condition' => 'grumpy', 'severity' => $levels[$status], 'input' => 'upgrades'] : null;
        }
        if ($type === 'performance') {
            $levels = [result::WARNING => self::SEV_MINOR, result::ERROR => self::SEV_MODERATE,
                result::CRITICAL => self::SEV_SERIOUS];
            return isset($levels[$status]) ?
                ['condition' => 'tired', 'severity' => $levels[$status], 'input' => 'performance'] : null;
        }
        if (!isset($levels[$status])) {
            return null;
        }
        $input = $type === 'security' ? 'security' : 'status';
        $condition = $status === result::CRITICAL ? 'bedridden' : 'cold';
        return ['condition' => $condition, 'severity' => $levels[$status], 'input' => $input];
    }

    /**
     * Run every registered check.
     *
     * @return array[] each with keys type, ref, name, status, url
     */
    public static function default_check_results(): array {
        $reports = [
            'security' => '/report/security/index.php',
            'status' => '/report/status/index.php',
            'performance' => '/report/performance/index.php',
        ];
        $results = [];
        foreach (manager::TYPES as $type) {
            foreach (manager::get_checks($type) as $check) {
                $ref = $check->get_ref();
                if (in_array($ref, self::DIRECT_REFS)) {
                    continue;
                }
                try {
                    $status = $check->get_result()->get_status();
                } catch (\Throwable $e) {
                    // A broken third-party check must not stop the check-up.
                    continue;
                }
                $url = (new \moodle_url($reports[$type], ['detail' => $ref]))->out_as_local_url(false);
                $link = $check->get_action_link();
                if ($link && $link->url instanceof \moodle_url && $link->url->is_local_url()) {
                    $url = $link->url->out_as_local_url(false);
                }
                $results[] = ['type' => $type, 'ref' => $ref, 'name' => $check->get_name(),
                    'status' => $status, 'url' => $url];
            }
        }
        return $results;
    }

    /**
     * Pick the condition to show: the worst severity, ties broken by self::CONDITIONS order.
     *
     * @param array[] $problems problems
     * @return array [condition|null, severity, other conditions (worst first)]
     */
    public static function summarise(array $problems): array {
        $worst = [];
        foreach ($problems as $problem) {
            $c = $problem['condition'];
            $worst[$c] = max($worst[$c] ?? 0, (int)$problem['severity']);
        }
        if (!$worst) {
            return [null, self::SEV_NONE, []];
        }
        $order = array_flip(self::CONDITIONS);
        uksort($worst, function ($a, $b) use ($worst, $order) {
            return [$worst[$b], $order[$a] ?? 99] <=> [$worst[$a], $order[$b] ?? 99];
        });
        $conditions = array_keys($worst);
        $main = array_shift($conditions);
        return [$main, $worst[$main], $conditions];
    }

    /**
     * Sort problems worst first.
     *
     * @param array[] $problems problems
     * @return array[]
     */
    public static function sort(array $problems): array {
        $order = array_flip(self::CONDITIONS);
        usort($problems, function ($a, $b) use ($order) {
            return [$b['severity'], $order[$a['condition']] ?? 99] <=> [$a['severity'], $order[$b['condition']] ?? 99];
        });
        return $problems;
    }
}
