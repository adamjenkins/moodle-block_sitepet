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

/**
 * Watches moodle/moodle on GitHub for new point releases on the site's own branch.
 *
 * One check is exactly one request: GitHub's "matching refs" endpoint returns every tag that starts
 * with a prefix (v5.3.) in one unpaginated response, so the hundreds of other tags are never fetched.
 * Every request is logged before it is sent, and no request is made while 30 have been made in the
 * last hour, half of GitHub's unauthenticated limit of 60 an hour per address. Only the branch, the
 * versions already seen, the announced version, the request times and the outcome of the last check
 * (result, short detail, failures in a row, newest version) are stored (plugin config).
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class releasewatch {
    /** @var int Most GitHub requests SitePet makes in any hour. */
    const MAX_REQUESTS_PER_HOUR = 30;

    /** @var string The watched repository (fixed). */
    const REPO = 'moodle/moodle';

    /** @var string API address; the tag prefix is appended. */
    const API = 'https://api.github.com/repos/moodle/moodle/git/matching-refs/tags/';

    /** @var int Default check frequency (seconds); 0 means never. */
    const DEFAULT_FREQUENCY = HOURSECS;

    /** @var int Failed checks in a row before the block says it cannot check GitHub. */
    const FAILURES_BEFORE_WARNING = 3;

    /** @var string[] Check results that count as a failure. */
    const FAILED_RESULTS = ['unreachable', 'httperror', 'unexpected'];

    /** @var int[] The frequencies offered in the settings (seconds; 0 = never). */
    const FREQUENCIES = [0, 15 * MINSECS, 30 * MINSECS, HOURSECS, 3 * HOURSECS, 6 * HOURSECS, 12 * HOURSECS, DAYSECS];

    /**
     * The site's branch as "major.minor" (503 is 5.3), or null if unknown.
     *
     * @return string|null
     */
    public static function site_branch(): ?string {
        global $CFG;
        $branch = (int)($CFG->branch ?? 0);
        if ($branch < 100) {
            return null;
        }
        return intdiv($branch, 100) . '.' . ($branch % 100);
    }

    /**
     * The Moodle version the site runs, as "x.y.z" ("5.3.1+ (Build: ...)" is 5.3.1).
     *
     * @return string
     */
    public static function running_version(): string {
        global $CFG;
        if (preg_match('/^(\d+)\.(\d+)(?:\.(\d+))?/', (string)($CFG->release ?? ''), $m)) {
            return $m[1] . '.' . $m[2] . '.' . ($m[3] ?? '0');
        }
        return '0.0.0';
    }

    /**
     * How often to check, in seconds; 0 means never.
     *
     * @return int
     */
    public static function frequency(): int {
        $value = get_config('block_sitepet', 'releasewatchfrequency');
        if ($value === false || $value === '' || $value === null) {
            return self::DEFAULT_FREQUENCY;
        }
        $value = (int)$value;
        // A value from anywhere but the settings form (CLI, database) is held to the offered choices.
        if (!in_array($value, self::FREQUENCIES, true)) {
            return self::DEFAULT_FREQUENCY;
        }
        return $value;
    }

    /**
     * The stored watch data.
     *
     * @return \stdClass
     */
    public static function load(): \stdClass {
        $data = (object)[
            'branch' => '',
            'seen' => [],
            'announce' => '',
            'lastcheck' => 0,
            'requests' => [],
            'pauseduntil' => 0,
            'lastresult' => '',
            'lastdetail' => '',
            'failures' => 0,
            'newest' => '',
        ];
        $stored = json_decode((string)get_config('block_sitepet', 'releasewatch'), true);
        if (is_array($stored)) {
            foreach ($stored as $key => $value) {
                if (property_exists($data, $key)) {
                    $data->$key = $value;
                }
            }
        }
        $data->seen = is_array($data->seen) ? array_values(array_map('strval', $data->seen)) : [];
        $data->requests = is_array($data->requests) ? array_values(array_map('intval', $data->requests)) : [];
        $data->lastresult = (string)$data->lastresult;
        $data->lastdetail = (string)$data->lastdetail;
        $data->failures = (int)$data->failures;
        $data->newest = (string)$data->newest;
        return $data;
    }

    /**
     * Store the watch data.
     *
     * @param \stdClass $data data
     */
    public static function save(\stdClass $data): void {
        set_config('releasewatch', json_encode($data), 'block_sitepet');
    }

    /**
     * Record the outcome of a check and store the data.
     *
     * A failure adds one to the failures in a row and success resets them; GitHub's rate limit is
     * neither, since GitHub was reached and asked for a pause.
     *
     * @param \stdClass $data data
     * @param string $result ok, unreachable, httperror, unexpected or ratelimit
     * @param string $detail short detail shown to administrators (error message, HTTP status)
     */
    protected static function record(\stdClass $data, string $result, string $detail = ''): void {
        $data->lastresult = $result;
        $data->lastdetail = \core_text::substr(trim(preg_replace('/\s+/', ' ', $detail)), 0, 200);
        if ($result === 'ok') {
            $data->failures = 0;
        } else if (in_array($result, self::FAILED_RESULTS, true)) {
            $data->failures = (int)$data->failures + 1;
        }
        self::save($data);
    }

    /**
     * Requests made in the hour before $now.
     *
     * @param \stdClass $data data (pruned in place)
     * @param int $now current time
     * @return int
     */
    public static function requests_in_last_hour(\stdClass $data, int $now): int {
        $data->requests = array_values(array_filter($data->requests, fn($t) => $t > $now - HOURSECS && $t <= $now));
        return count($data->requests);
    }

    /**
     * The stable versions of one branch among GitHub refs, sorted oldest first.
     *
     * Pre-releases (v5.3.0-beta, -rc1) and other branches are ignored.
     *
     * @param array $refs decoded refs (each with a "ref" such as "refs/tags/v5.3.2")
     * @param string $branch "major.minor"
     * @return string[]
     */
    public static function versions_from_refs(array $refs, string $branch): array {
        $versions = [];
        $pattern = '/^refs\/tags\/v' . preg_quote($branch, '/') . '\.(\d+)$/';
        foreach ($refs as $ref) {
            if (is_array($ref) && isset($ref['ref']) && preg_match($pattern, (string)$ref['ref'], $m)) {
                $versions[] = $branch . '.' . (int)$m[1];
            }
        }
        $versions = array_values(array_unique($versions));
        usort($versions, 'version_compare');
        return $versions;
    }

    /**
     * Check GitHub if a check is due. Never sends more than MAX_REQUESTS_PER_HOUR requests an hour.
     *
     * @param int $now current time
     * @return string what happened, for the task log
     */
    public static function run(int $now): string {
        $frequency = self::frequency();
        if ($frequency === 0) {
            return self::log('off');
        }
        $branch = self::site_branch();
        if ($branch === null) {
            return self::log('nobranch');
        }
        $data = self::load();
        if ($now < (int)$data->pauseduntil) {
            return self::log('paused', userdate((int)$data->pauseduntil));
        }
        // A little slack, so a check due "in an hour" is not pushed to the next task run by cron jitter.
        if ($data->lastcheck && $now - (int)$data->lastcheck < $frequency - 30) {
            return self::log('notdue');
        }
        if (self::requests_in_last_hour($data, $now) >= self::MAX_REQUESTS_PER_HOUR) {
            self::save($data);
            return self::log('capped', self::MAX_REQUESTS_PER_HOUR);
        }

        // The request counts from the moment it is attempted, whatever happens to it.
        $data->requests[] = $now;
        $data->lastcheck = $now;
        self::save($data);

        $url = self::API . 'v' . $branch . '.';
        try {
            $client = \core\di::get(\core\http_client::class);
            $response = $client->get($url, [
                'http_errors' => false,
                'timeout' => 15,
                'allow_redirects' => false,
                'headers' => [
                    'Accept' => 'application/vnd.github+json',
                    'User-Agent' => 'Moodle block_sitepet',
                ],
            ]);
        } catch (\Throwable $e) {
            self::record($data, 'unreachable', $e->getMessage());
            return self::log('unreachable', $e->getMessage());
        }

        $status = $response->getStatusCode();
        $remaining = $response->getHeaderLine('X-RateLimit-Remaining');
        $reset = (int)$response->getHeaderLine('X-RateLimit-Reset');
        if ($status === 403 || $status === 429 || ($remaining !== '' && (int)$remaining === 0)) {
            // Rate-limited, or this was the address's last request: wait as GitHub says (an hour if it does not say).
            $retryafter = (int)$response->getHeaderLine('Retry-After');
            $until = $retryafter > 0 ? $now + $retryafter : ($reset > $now ? $reset : $now + HOURSECS);
            $data->pauseduntil = min($until, $now + DAYSECS);
            self::save($data);
            if ($status === 403 || $status === 429) {
                self::record($data, 'ratelimit', (string)$status);
                return self::log('ratelimit', (object)['status' => $status, 'until' => userdate($data->pauseduntil)]);
            }
        }
        if ($status === 404) {
            self::record($data, 'httperror', '404');
            return self::log('notfound', self::REPO);
        }
        if ($status !== 200) {
            self::record($data, 'httperror', (string)$status);
            return self::log('httperror', $status);
        }
        $refs = json_decode((string)$response->getBody(), true);
        if (!is_array($refs) || ($refs !== [] && !array_is_list($refs))) {
            self::record($data, 'unexpected');
            return self::log('unexpected');
        }

        $versions = self::versions_from_refs($refs, $branch);
        $data->newest = $versions ? end($versions) : '';
        $running = self::running_version();
        $first = $data->branch !== $branch;
        if ($first) {
            // First check, or the site moved to another branch: start the list afresh.
            $data->branch = $branch;
            $data->seen = $versions;
            $data->announce = '';
            $new = [];
        } else {
            $new = array_values(array_filter(
                array_diff($versions, $data->seen),
                fn($version) => version_compare($version, $running, '>')
            ));
            $data->seen = array_values(array_unique(array_merge($data->seen, $versions)));
            usort($data->seen, 'version_compare');
        }

        // Owner, 2026-12-07: whenever GitHub has a release of this branch newer than the site runs, say so, whether it
        // appeared just now, was there at the first check, or was filed as seen by an older version of this plugin.
        // `announce` is the newest version the administrators were notified about, so each is notified once.
        $newest = self::newest_known($data);
        $notify = $newest !== '' && version_compare($newest, $running, '>') &&
            ($data->announce === '' || version_compare($newest, $data->announce, '>'));
        if ($notify) {
            $data->announce = $newest;
        }
        self::record($data, 'ok');
        $sent = $notify ? self::notify($newest) : 0;

        if ($notify) {
            $said = self::log('notified', (object)['newest' => $newest, 'running' => $running, 'sent' => $sent]);
        } else if ($newest !== '' && version_compare($newest, $running, '>')) {
            $said = self::log('announced', $newest);
        } else {
            $said = self::log('nothingnewer', $running);
        }
        if ($first) {
            return self::log('first', (object)['branch' => $branch, 'count' => count($versions), 'said' => $said]);
        }
        if (!$new) {
            return self::log('nonew', (object)['branch' => $branch, 'said' => $said]);
        }
        return self::log('new', (object)['versions' => implode(', ', $new), 'said' => $said]);
    }

    /**
     * A line for the task log, from the language strings releasewatchlog_*.
     *
     * @param string $key the part of the string id after releasewatchlog_
     * @param mixed $a the string's placeholder value(s)
     * @return string
     */
    protected static function log(string $key, $a = null): string {
        return get_string('releasewatchlog_' . $key, 'block_sitepet', $a);
    }

    /**
     * The newest version of the stored branch known from GitHub (the last check, the seen list, the announced one).
     *
     * @param \stdClass $data data
     * @return string "x.y.z", or '' if none
     */
    protected static function newest_known(\stdClass $data): string {
        $newest = '';
        foreach (array_merge($data->seen, [$data->newest, $data->announce]) as $version) {
            $version = (string)$version;
            if ($version !== '' && ($newest === '' || version_compare($version, $newest, '>'))) {
                $newest = $version;
            }
        }
        return $newest;
    }

    /**
     * The version the block should announce, or null.
     *
     * The newest release of the site's branch known from GitHub, as long as it is newer than what the site runs. Read
     * from the stored data, so it shows without waiting for a check.
     *
     * @return string|null
     */
    public static function announcement(): ?string {
        if (self::frequency() === 0) {
            return null;
        }
        $data = self::load();
        if ($data->branch === '' || $data->branch !== self::site_branch()) {
            return null;
        }
        $newest = self::newest_known($data);
        if ($newest === '' || !version_compare($newest, self::running_version(), '>')) {
            return null;
        }
        return $newest;
    }

    /**
     * The outcome of the last check, in words, for the settings page.
     *
     * @return string
     */
    public static function status_text(): string {
        if (self::frequency() === 0) {
            return get_string('releasewatchstatus_off', 'block_sitepet');
        }
        $data = self::load();
        $result = $data->lastresult;
        if ($result === 'ok' && $data->newest === '') {
            $result = 'oknone';
        }
        $known = ['ok', 'oknone', 'unreachable', 'httperror', 'unexpected', 'ratelimit'];
        if (!$data->lastcheck || !in_array($result, $known, true)) {
            return get_string('releasewatchstatus_none', 'block_sitepet');
        }
        $format = get_string('strftimedatetimeshort', 'langconfig');
        $a = (object)[
            'time' => userdate((int)$data->lastcheck, $format),
            'branch' => s($data->branch),
            'newest' => $data->newest,
            'running' => self::running_version(),
            // Core prints the settings heading description as HTML, and the detail is an error text from the network.
            'detail' => s($data->lastdetail),
            'failures' => (int)$data->failures,
            'until' => userdate((int)$data->pauseduntil, $format),
        ];
        return get_string('releasewatchstatus_' . $result, 'block_sitepet', $a);
    }

    /**
     * The block's warning when the last checks all failed, or null.
     *
     * @return string|null
     */
    public static function warning(): ?string {
        if (self::frequency() === 0) {
            return null;
        }
        $data = self::load();
        if ($data->failures < self::FAILURES_BEFORE_WARNING || !in_array($data->lastresult, self::FAILED_RESULTS, true)) {
            return null;
        }
        return get_string(
            'releasewatchwarning',
            'block_sitepet',
            (object)['name' => notifier::pet_name(), 'failures' => (int)$data->failures]
        );
    }

    /**
     * The settings page section where the release checks are set (and switched off).
     *
     * @return \moodle_url
     */
    public static function settings_url(): \moodle_url {
        return new \moodle_url('/admin/settings.php', ['section' => 'blocksettingsitepet'], 'admin-releasewatchfrequency');
    }

    /**
     * The release notes page for a version.
     *
     * @param string $version "x.y.z"
     * @return \moodle_url
     */
    public static function notes_url(string $version): \moodle_url {
        [$major, $minor] = explode('.', $version);
        return new \moodle_url("https://moodledev.io/general/releases/{$major}.{$minor}/{$version}");
    }

    /**
     * Tell every site administrator about one new release.
     *
     * @param string $version "x.y.z"
     * @return int administrators notified
     */
    protected static function notify(string $version): int {
        $notes = self::notes_url($version)->out(false);
        $a = (object)[
            'name' => notifier::pet_name(),
            'version' => $version,
            'running' => self::running_version(),
            'notes' => $notes,
        ];
        $sent = 0;
        foreach (get_admins() as $admin) {
            $message = new \core\message\message();
            $message->component = 'block_sitepet';
            $message->name = 'newrelease';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $admin;
            $message->subject = get_string('releasesubject', 'block_sitepet', $version);
            $message->fullmessage = get_string('releasebody', 'block_sitepet', $a);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = \html_writer::tag('p', s(get_string('releaseintro', 'block_sitepet', $a))) .
                \html_writer::tag('p', \html_writer::link($notes, s(get_string('releasenotes', 'block_sitepet', $version))));
            $message->smallmessage = get_string('releasesubject', 'block_sitepet', $version);
            $message->notification = 1;
            $message->contexturl = $notes;
            $message->contexturlname = get_string('releasenotes', 'block_sitepet', $version);
            if (message_send($message)) {
                $sent++;
            }
        }
        return $sent;
    }
}
