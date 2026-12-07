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

use block_sitepet\local\releasewatch;
use GuzzleHttp\Psr7\Response;

/**
 * Tests for the watch on new Moodle releases.
 *
 * @package    block_sitepet
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_sitepet\local\releasewatch
 * @covers     \block_sitepet\task\watch_releases
 */
final class releasewatch_test extends \advanced_testcase {
    /** @var array requests the mocked client received */
    protected $history = [];

    /** @var \GuzzleHttp\Handler\MockHandler queued responses */
    protected $mock;

    /**
     * Pretend the site runs 5.3.1 and mock GitHub.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        $CFG->branch = '503';
        $CFG->release = '5.3.1+ (Build: 20261117)';
        $this->history = [];
        $this->mock = $this->get_mocked_http_client($this->history)['mock'];
    }

    /**
     * A GitHub answer listing these tags.
     *
     * @param string[] $tags tag names
     * @param array $headers extra headers
     * @return Response
     */
    protected function tags(array $tags, array $headers = []): Response {
        $refs = array_map(fn($t) => ['ref' => 'refs/tags/' . $t, 'object' => ['sha' => sha1($t), 'type' => 'tag']], $tags);
        return new Response(
            200,
            $headers + ['Content-Type' => 'application/json', 'X-RateLimit-Remaining' => '50'],
            json_encode($refs)
        );
    }

    /**
     * The first check remembers what exists (none of it newer than the site); a later new release notifies every
     * admin and is announced.
     */
    public function test_baseline_then_new_release(): void {
        $admin2 = $this->getDataGenerator()->create_user();
        set_config('siteadmins', get_config('core', 'siteadmins') . ',' . $admin2->id);
        $sink = $this->redirectMessages();
        $now = time();

        $this->mock->append($this->tags(['v5.3.0', 'v5.3.0-beta', 'v5.3.0-rc1', 'v5.3.1']));
        $this->assertStringContainsString('first look', releasewatch::run($now));
        $this->assertCount(1, $this->history);
        $this->assertSame(
            'https://api.github.com/repos/moodle/moodle/git/matching-refs/tags/v5.3.',
            (string)$this->history[0]['request']->getUri()
        );
        $this->assertSame(0, $sink->count());
        $this->assertNull(releasewatch::announcement());
        $this->assertSame(['5.3.0', '5.3.1'], releasewatch::load()->seen);

        // Not due yet: no request.
        releasewatch::run($now + 10 * MINSECS);
        $this->assertCount(1, $this->history);

        // An hour later: 5.3.3 is out (5.3.2 was skipped in this test's story), and a beta that does not count.
        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1', 'v5.3.10-beta', 'v5.3.3']));
        $this->assertStringContainsString(
            'new Moodle release(s) 5.3.3; Moodle 5.3.3 is newer than 5.3.1; 2 notification(s)',
            releasewatch::run($now + HOURSECS)
        );
        $messages = $sink->get_messages();
        $this->assertCount(2, $messages);
        $this->assertSame('newrelease', $messages[0]->eventtype);
        $this->assertSame('Hey! Moodle 5.3.3 is out!', $messages[0]->subject);
        $this->assertStringContainsString('You might want to upgrade.', $messages[0]->fullmessage);
        $this->assertStringContainsString('This site runs Moodle 5.3.1.', $messages[0]->fullmessage);
        $this->assertStringContainsString('https://moodledev.io/general/releases/5.3/5.3.3', $messages[0]->fullmessage);
        $this->assertEqualsCanonicalizing([get_admin()->id, $admin2->id], array_column($messages, 'useridto'));
        $this->assertSame('5.3.3', releasewatch::announcement());

        // The same tags again: nothing new, no messages.
        $sink->clear();
        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1', 'v5.3.3']));
        releasewatch::run($now + 2 * HOURSECS);
        $this->assertSame(0, $sink->count());
        $this->assertSame('5.3.3', releasewatch::announcement());
    }

    /**
     * A release newer than the site's is news even on the very first check (owner, 2026-12-07: a 5.3.1 site with
     * the 5.3.2 tag out showed nothing).
     */
    public function test_first_check_announces_release_newer_than_site(): void {
        $sink = $this->redirectMessages();
        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1', 'v5.3.2']));
        $this->assertStringContainsString('first look', releasewatch::run(time()));
        $this->assertSame('5.3.2', releasewatch::announcement());
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertSame('Hey! Moodle 5.3.2 is out!', $messages[0]->subject);
    }

    /**
     * A site whose earlier check already filed a newer release as seen (0.2.0/0.2.1 baseline) still announces it,
     * without a check, and notifies once at the next check (owner, 2026-12-07: status said 5.3.2 is newest, site runs
     * 5.3.1, and Byte was just happy).
     */
    public function test_newer_release_already_seen_is_announced(): void {
        $sink = $this->redirectMessages();
        set_config('releasewatch', json_encode(['branch' => '5.3', 'seen' => ['5.3.0', '5.3.1', '5.3.2'],
            'announce' => '', 'lastcheck' => time() - DAYSECS]), 'block_sitepet');
        $this->assertSame('5.3.2', releasewatch::announcement());

        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1', 'v5.3.2']));
        releasewatch::run(time());
        $this->assertSame('5.3.2', releasewatch::announcement());
        $this->assertSame(1, $sink->count());

        // The next check finds nothing new: no second notification.
        $sink->clear();
        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1', 'v5.3.2']));
        releasewatch::run(time() + HOURSECS);
        $this->assertSame(0, $sink->count());
        $this->assertSame('5.3.2', releasewatch::announcement());
    }

    /**
     * The status line is printed as HTML on the settings page (core's heading template), so the stored error text
     * is escaped in it.
     */
    public function test_status_text_escapes_error_detail(): void {
        set_config('releasewatch', json_encode(['branch' => '5.3', 'lastcheck' => time(), 'lastresult' => 'unreachable',
            'lastdetail' => 'Theo &amp; <b>proxy</b>', 'failures' => 1]), 'block_sitepet');
        $text = releasewatch::status_text();
        $this->assertStringContainsString('could not reach GitHub (Theo &amp;amp; &lt;b&gt;proxy&lt;/b&gt;)', $text);
        $this->assertStringNotContainsString('<b>', $text);
    }

    /**
     * Only the site's branch counts; tags of other branches never reach it, and old ones are not announced.
     */
    public function test_only_running_branch_counts(): void {
        $sink = $this->redirectMessages();
        $now = time();
        $this->mock->append($this->tags(['v5.3.0']));
        releasewatch::run($now);
        // A 5.2 or 5.4 tag in the answer is ignored; 5.3.1 is what the site already runs.
        $this->mock->append($this->tags(['v5.2.9', 'v5.3.0', 'v5.3.1', 'v5.4.0', 'v4.5.20']));
        $this->assertStringContainsString('no new Moodle 5.3 release', releasewatch::run($now + HOURSECS));
        $this->assertSame(0, $sink->count());
        $this->assertNull(releasewatch::announcement());
        $this->assertStringEndsWith('/tags/v5.3.', (string)$this->history[1]['request']->getUri());
    }

    /**
     * The announcement stays until a newer release replaces it or the site runs that version or later.
     */
    public function test_announcement_replaced_then_cleared_by_upgrade(): void {
        global $CFG;
        $sink = $this->redirectMessages();
        $now = time();
        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1']));
        releasewatch::run($now);
        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1', 'v5.3.2']));
        releasewatch::run($now + HOURSECS);
        $this->assertSame('5.3.2', releasewatch::announcement());
        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1', 'v5.3.2', 'v5.3.3']));
        releasewatch::run($now + 2 * HOURSECS);
        $this->assertSame('5.3.3', releasewatch::announcement());
        $this->assertSame(2, $sink->count());

        $CFG->release = '5.3.3 (Build: 20261210)';
        $this->assertNull(releasewatch::announcement());

        // Upgraded to 5.4.0: the first check on the new branch is a new baseline, but 5.4.1 is newer than the site.
        $CFG->branch = '504';
        $CFG->release = '5.4.0 (Build: 20270420)';
        $this->mock->append($this->tags(['v5.4.0', 'v5.4.1']));
        $this->assertStringContainsString('first look at Moodle 5.4', releasewatch::run($now + 3 * HOURSECS));
        $this->assertSame(3, $sink->count());
        $this->assertSame('5.4.1', releasewatch::announcement());
    }

    /**
     * Every check's outcome is kept for the settings page; three failures in a row make the block say so, a rate
     * limit is not a failure, success clears it, and Never hides it.
     */
    public function test_outcome_recorded_and_failures_warned(): void {
        $now = time();
        $this->assertSame('Not checked yet.', releasewatch::status_text());

        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1']));
        releasewatch::run($now);
        $data = releasewatch::load();
        $this->assertSame('ok', $data->lastresult);
        $this->assertSame('5.3.1', $data->newest);
        $this->assertStringContainsString(
            'OK. The newest Moodle 5.3 release on GitHub is 5.3.1; this site runs 5.3.1.',
            releasewatch::status_text()
        );

        $down = fn() => new \GuzzleHttp\Exception\ConnectException(
            "Could not resolve\n host: api.github.com",
            new \GuzzleHttp\Psr7\Request('GET', releasewatch::API)
        );
        $this->mock->append($down());
        releasewatch::run($now + HOURSECS);
        $this->mock->append($down());
        releasewatch::run($now + 2 * HOURSECS);
        $this->assertSame(2, releasewatch::load()->failures);
        $this->assertNull(releasewatch::warning());

        // GitHub's rate limit neither counts as a failure nor resets the count.
        $this->mock->append(new Response(429, ['Retry-After' => '60'], ''));
        releasewatch::run($now + 3 * HOURSECS);
        $this->assertSame('ratelimit', releasewatch::load()->lastresult);
        $this->assertSame(2, releasewatch::load()->failures);
        $this->assertStringContainsString('GitHub asked for a pause (HTTP 429)', releasewatch::status_text());

        $this->mock->append($down());
        releasewatch::run($now + 4 * HOURSECS);
        $this->assertSame(3, releasewatch::load()->failures);
        $this->assertStringContainsString(
            'could not reach GitHub (Could not resolve host: api.github.com). Failed checks in a row: 3.',
            releasewatch::status_text()
        );
        $this->assertSame("Byte can't check GitHub for new Moodle releases: the last 3 checks failed.", releasewatch::warning());

        $this->mock->append(new Response(500, [], 'oops'));
        releasewatch::run($now + 5 * HOURSECS);
        $this->assertStringContainsString(
            'GitHub answered with an error (HTTP 500). Failed checks in a row: 4.',
            releasewatch::status_text()
        );

        set_config('releasewatchfrequency', 0, 'block_sitepet');
        $this->assertNull(releasewatch::warning());
        $this->assertSame('Release checks are off.', releasewatch::status_text());
        set_config('releasewatchfrequency', HOURSECS, 'block_sitepet');

        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1']));
        releasewatch::run($now + 6 * HOURSECS);
        $this->assertSame(0, releasewatch::load()->failures);
        $this->assertNull(releasewatch::warning());
    }

    /**
     * Errors are logged and retried later, never announced.
     */
    public function test_errors_are_skipped(): void {
        $sink = $this->redirectMessages();
        $now = time();
        $this->mock->append($this->tags(['v5.3.0', 'v5.3.1']));
        releasewatch::run($now);
        $seen = releasewatch::load()->seen;

        $this->mock->append(new Response(404, [], '{"message":"Not Found"}'));
        $this->assertStringContainsString('HTTP 404', releasewatch::run($now + HOURSECS));
        $this->mock->append(new Response(500, [], 'oops'));
        $this->assertStringContainsString('HTTP 500', releasewatch::run($now + 2 * HOURSECS));
        $this->mock->append(new Response(200, [], '{"message":"not a list"}'));
        $this->assertStringContainsString('unexpected', releasewatch::run($now + 3 * HOURSECS));
        $this->mock->append(new \GuzzleHttp\Exception\ConnectException(
            'down',
            new \GuzzleHttp\Psr7\Request('GET', releasewatch::API)
        ));
        $this->assertStringContainsString('could not reach GitHub', releasewatch::run($now + 4 * HOURSECS));

        $this->assertSame(0, $sink->count());
        $this->assertSame($seen, releasewatch::load()->seen);
        $this->assertNull(releasewatch::announcement());
        // Each failed check was a request, logged; only the last is still within the hour.
        $this->assertCount(5, $this->history);
        $this->assertSame([$now + 4 * HOURSECS], releasewatch::load()->requests);
    }

    /**
     * A 403 or 429 pauses the watch until GitHub's reset time.
     */
    public function test_rate_limited_pauses(): void {
        $now = time();
        $this->mock->append(new Response(
            403,
            ['X-RateLimit-Remaining' => '0', 'X-RateLimit-Reset' => (string)($now + 1200)],
            '{"message":"API rate limit exceeded"}'
        ));
        $this->assertStringContainsString('rate limit (HTTP 403)', releasewatch::run($now));
        $this->assertSame($now + 1200, releasewatch::load()->pauseduntil);
        set_config('releasewatchfrequency', 15 * MINSECS, 'block_sitepet');
        $this->assertStringContainsString('wait until', releasewatch::run($now + 1000));
        $this->assertCount(1, $this->history);

        $this->mock->append(new Response(429, ['Retry-After' => '60'], ''));
        releasewatch::run($now + 1300);
        $this->assertSame($now + 1360, releasewatch::load()->pauseduntil);
        $this->assertCount(2, $this->history);
    }

    /**
     * Never more than 30 requests in an hour, however often the task is run; Never switches it off.
     */
    public function test_hourly_cap_and_never(): void {
        $now = time();
        $data = releasewatch::load();
        // 30 requests in the last hour, whatever made them.
        $data->requests = array_map(fn($i) => $now - 3000 + $i * 60, range(0, 29));
        releasewatch::save($data);
        set_config('releasewatchfrequency', 15 * MINSECS, 'block_sitepet');
        $this->assertStringContainsString('30 GitHub requests in the last hour', releasewatch::run($now));
        $this->assertCount(0, $this->history);

        // Once the oldest falls out of the hour, one more is allowed.
        $this->mock->append($this->tags(['v5.3.0']));
        releasewatch::run($now + 601);
        $this->assertCount(1, $this->history);
        $this->assertCount(30, releasewatch::load()->requests);

        // A frequency that is not one of the choices falls back to hourly.
        set_config('releasewatchfrequency', 1, 'block_sitepet');
        $this->assertSame(HOURSECS, releasewatch::frequency());

        set_config('releasewatchfrequency', 0, 'block_sitepet');
        $this->assertSame('Release watch is off.', releasewatch::run($now + DAYSECS));
        $this->assertCount(1, $this->history);
    }

    /**
     * The task runs the watch and logs what happened.
     */
    public function test_task(): void {
        $this->mock->append($this->tags(['v5.3.0']));
        $this->expectOutputRegex('/Release watch: first look at Moodle 5\.3/');
        (new \block_sitepet\task\watch_releases())->execute();
    }
}
