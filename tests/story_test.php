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
use block_sitepet\local\story;

/**
 * Tests for the pet's stories: memory, traits, speech, clothes, the diary and explanations.
 *
 * @package    block_sitepet
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_sitepet\local\story
 * @covers     \block_sitepet\task\send_diary
 */
final class story_test extends \advanced_testcase {
    /**
     * A time in UTC.
     *
     * @param string $when date and time, e.g. '2026-11-18 12:00'
     * @return \DateTimeImmutable
     */
    protected function at(string $when): \DateTimeImmutable {
        return new \DateTimeImmutable($when, new \DateTimeZone('UTC'));
    }

    /**
     * A state that has had a check-up, with no news.
     *
     * @param int $now time of the check-up
     * @return \stdClass
     */
    protected function checked_state(int $now): \stdClass {
        $state = state::fresh();
        $state->timechecked = $now;
        $state->born = $now - 10 * DAYSECS;
        return $state;
    }

    /**
     * A security check problem.
     *
     * @param string $ref check ref
     * @param string $name check name
     * @return array
     */
    protected function check_problem(string $ref, string $name): array {
        return ['condition' => 'cold', 'severity' => health::SEV_MODERATE, 'source' => $ref, 'input' => 'security',
            'stringid' => 'checksecurity', 'a' => $name, 'url' => '/report/security/index.php'];
    }

    /**
     * Story 1: a long cron outage leaves a grudge for a day; a week later the pet forgives.
     */
    public function test_cron_outage_and_forgiveness(): void {
        $this->resetAfterTest();
        $start = $this->at('2026-11-02 12:00')->getTimestamp();
        $state = $this->checked_state($start);

        story::feed($state, $start);
        story::feed($state, $start + 15 * MINSECS);
        $this->assertNull(story::last_event($state, 'cronoutage'), 'A short gap is no outage');

        $back = $start + 15 * MINSECS + 6 * HOURSECS;
        story::feed($state, $back);
        $this->assertSame(6 * HOURSECS, story::last_event($state, 'cronoutage')['a']);
        $line = story::speech($state, $this->at('2026-11-02 20:00'));
        $this->assertSame('You forgot to feed me for 6 hours... I\'m keeping an eye on you.', $line);

        story::track_forgiveness($state, $back + 6 * DAYSECS);
        $this->assertNull(story::last_event($state, 'forgiven'));
        story::track_forgiveness($state, $back + WEEKSECS);
        story::track_forgiveness($state, $back + WEEKSECS + HOURSECS);
        $this->assertCount(1, array_filter($state->events, fn($e) => $e['type'] === 'forgiven'));
        $local = (new \DateTimeImmutable('@' . ($back + WEEKSECS + HOURSECS)))->setTimezone(new \DateTimeZone('UTC'));
        $this->assertStringContainsString('I forgive you for the cron thing', story::speech($state, $local));
    }

    /**
     * Small talk follows the pet's health: carefree lines only when nothing is wrong.
     */
    public function test_small_talk_when_unwell(): void {
        $this->resetAfterTest();
        foreach (['2026-11-17 12:00', '2026-11-18 12:00', '2026-11-19 12:00'] as $when) {
            $local = $this->at($when);
            $state = $this->checked_state($local->getTimestamp());
            $this->assertStringNotContainsString('lick me', story::speech($state, $local));
            $this->assertStringContainsString('lick me', story::speech($state, $local, true));
        }
    }

    /**
     * Story 2: a task failing for days in a row is named.
     */
    public function test_failing_task_is_named(): void {
        $this->resetAfterTest();
        $now = $this->at('2026-11-18 12:00')->getTimestamp();
        $state = $this->checked_state($now);
        story::track_tasks($state, ['\core\task\foo_task'], $now - 4 * DAYSECS);
        story::track_tasks($state, ['\core\task\foo_task', '\core\task\bar_task'], $now - DAYSECS);
        $this->assertSame(
            ['\core\task\foo_task' => $now - 4 * DAYSECS, '\core\task\bar_task' => $now - DAYSECS],
            $state->taskfails
        );
        $this->assertSame(
            '"\core\task\foo_task" has given me a tummy ache for 4 days in a row.',
            story::speech($state, $this->at('2026-11-18 12:00'))
        );

        story::track_tasks($state, [], $now);
        $this->assertSame([], $state->taskfails);
    }

    /**
     * Story 3: a nearly full disk makes the pet rounder; freeing a lot of space is weight lost.
     */
    public function test_disk_weight(): void {
        $this->resetAfterTest();
        $now = $this->at('2026-11-18 12:00')->getTimestamp();
        $state = $this->checked_state($now);
        $gb = 1024 * 1024 * 1024;

        story::track_disk($state, 20 * $gb, 100 * $gb, $now - HOURSECS);
        $skin = ['bodynormal' => true, 'hat' => true];
        story::dress($skin, 'happy', $state, $this->at('2026-11-18 12:00'), false);
        $this->assertArrayHasKey('bodyround', $skin);
        $this->assertArrayNotHasKey('bodynormal', $skin);

        story::track_disk($state, 20.5 * $gb, 100 * $gb, $now - 30 * MINSECS);
        $this->assertNull(story::last_event($state, 'diskfreed'), 'Half a gigabyte is not worth mentioning');
        story::track_disk($state, 40 * $gb, 100 * $gb, $now);
        // Moodle writes sizes with a non-breaking space.
        $expected = 'I lost ' . display_size(19.5 * $gb) . '! I feel so light!';
        $this->assertSame($expected, story::speech($state, $this->at('2026-11-18 12:00')));
        $this->assertStringContainsString('19.5', $expected);
        $skin = ['bodynormal' => true];
        story::dress($skin, 'happy', $state, $this->at('2026-11-18 12:00'), false);
        $this->assertArrayHasKey('bodynormal', $skin);
    }

    /**
     * Story 4: fleas are remembered, nagged about after a month, and a bath follows the last update.
     */
    public function test_fleas_nag_and_bath(): void {
        $this->resetAfterTest();
        $now = $this->at('2026-11-18 12:00')->getTimestamp();
        $state = $this->checked_state($now);
        $fleas = ['condition' => 'fleas', 'severity' => health::SEV_MINOR, 'source' => 'plugins', 'input' => 'plugins',
            'stringid' => 'pluginupdates', 'a' => 3, 'url' => '/admin/plugins.php?updatesonly=1'];

        story::track_fleas($state, [$fleas], $now - 31 * DAYSECS);
        story::track_fleas($state, [$fleas], $now - DAYSECS);
        $this->assertSame($now - 31 * DAYSECS, $state->pluginsseen);
        $line = story::speech($state, $this->at('2026-11-18 12:00'));
        $this->assertSame('These fleas have been with me for 31 days. Please?', $line);

        story::track_fleas($state, [], $now);
        $this->assertSame(0, $state->pluginsseen);
        $this->assertSame(
            'Bath time! Every plugin is up to date and the fleas are gone.',
            story::speech($state, $this->at('2026-11-18 13:00'))
        );
        $skin = ['bodynormal' => true];
        story::dress($skin, 'fleas', $state, $this->at('2026-11-18 13:00'), true);
        $this->assertArrayHasKey('bubbles', $skin);
    }

    /**
     * Story 5: a record day is celebrated once; a quiet site makes the pet sleepy.
     */
    public function test_traffic_record_and_quiet(): void {
        $this->resetAfterTest();
        $now = $this->at('2026-11-18 12:00')->getTimestamp();
        $state = $this->checked_state($now);
        $state->activehistory = [40, 50, 45, 60, 55, 52, 48];

        story::track_traffic($state, 61, $now);
        story::track_traffic($state, 70, $now + HOURSECS);
        $this->assertCount(1, array_filter($state->events, fn($e) => $e['type'] === 'record'));
        $this->assertSame(70, $state->activepeak);
        $this->assertSame('Record day! 61 people visited. Party!', story::speech($state, $this->at('2026-11-18 14:00')));
        $this->assertFalse(story::is_quiet($state));

        $state = $this->checked_state($now);
        $state->activehistory = [40, 50, 45, 60, 55, 52, 48];
        story::track_traffic($state, 6, $now);
        $this->assertTrue(story::is_quiet($state));
        $this->assertSame('Quiet in here... where is everyone?', story::speech($state, $this->at('2026-11-18 12:00')));
        $skin = ['eyeshappy' => true, 'hat' => true, 'bodynormal' => true];
        story::dress($skin, 'happy', $state, $this->at('2026-11-18 12:00'), false);
        $this->assertArrayHasKey('eyeshalf', $skin);
        $this->assertArrayNotHasKey('eyeshappy', $skin);

        // Rollover keeps the day's peak in the history.
        $state = state::fresh();
        state::feed($state, $now);
        story::track_traffic($state, 12, $now);
        state::feed($state, $now + DAYSECS);
        $this->assertSame([12], $state->activehistory);
        $this->assertSame(0, $state->activepeak);
    }

    /**
     * Story 6: late at night the pet puts on a nightcap and sends the admin to bed; mornings get a greeting.
     */
    public function test_late_night_and_morning(): void {
        $this->resetAfterTest();
        $state = $this->checked_state($this->at('2026-11-18 02:00')->getTimestamp());
        $this->assertSame('Go to bed. I\'ll watch the site.', story::speech($state, $this->at('2026-11-18 02:00')));
        $skin = ['hat' => true, 'eyeshappy' => true, 'bodynormal' => true];
        story::dress($skin, 'happy', $state, $this->at('2026-11-18 02:00'), false);
        $this->assertArrayHasKey('nightcap', $skin);
        $this->assertArrayNotHasKey('hat', $skin);

        $this->assertSame('Good morning! *stretches*', story::speech($state, $this->at('2026-11-18 07:30')));

        // In the viewer's own time zone: 02:00 UTC is 11:00 in Tokyo.
        $tokyo = $this->at('2026-11-18 02:00')->setTimezone(new \DateTimeZone('Asia/Tokyo'));
        $this->assertStringNotContainsString('Go to bed', story::speech($state, $tokyo));
    }

    /**
     * Story 7: traits grow from history.
     */
    public function test_traits(): void {
        $this->resetAfterTest();
        $state = state::fresh();
        $this->assertSame('easygoing', story::get_trait($state));

        $state->quickupdates = 1;
        $this->assertSame('eager', story::get_trait($state));
        $state->slowupdates = 2;
        $this->assertSame('easygoing', story::get_trait($state));

        $state->streak = 14;
        $this->assertSame('confident', story::get_trait($state));

        $state->recent = array_fill(0, 5, ['day' => '20261101', 'worst' => 3, 'healthy' => false]);
        $this->assertSame('anxious', story::get_trait($state));
        $skin = ['bodynormal' => true];
        story::dress($skin, 'cold', $state, $this->at('2026-11-18 12:00'), true);
        $this->assertArrayHasKey('sweat', $skin);

        // Small talk in character when there is no news.
        $state->timechecked = $this->at('2026-11-18 12:00')->getTimestamp();
        $line = story::speech($state, $this->at('2026-11-18 12:00'));
        $this->assertContains($line, [get_string('say_anxious1', 'block_sitepet'), get_string('say_anxious2', 'block_sitepet'),
            get_string('say_anxious3', 'block_sitepet')]);
    }

    /**
     * Story 7: a core update installed quickly makes the pet eager; the release story's memory is closed.
     */
    public function test_core_update_installed(): void {
        global $CFG;
        $this->resetAfterTest();
        $now = time();
        $state = $this->checked_state($now);
        set_config('releaseseen', json_encode(['point' => (int)floor($CFG->version), 'version' => (float)$CFG->version,
            'time' => $now - 2 * DAYSECS]), 'block_sitepet');

        story::track_update($state, $now);
        $this->assertSame(1, $state->quickupdates);
        $this->assertSame('eager', story::get_trait($state));
        $event = story::last_event($state, 'updated');
        $this->assertSame(['release' => $CFG->release, 'days' => 2, 'quick' => true], $event['a']);
        $this->assertStringContainsString('I knew you would', story::event_line($event, new \DateTimeImmutable()));

        story::track_update($state, $now + HOURSECS);
        $this->assertSame(1, $state->quickupdates, 'Counted once');

        // Still waiting for a newer version: nothing happens.
        set_config(
            'releaseseen',
            json_encode(['point' => 1, 'version' => (float)$CFG->version + 1, 'time' => 0]),
            'block_sitepet'
        );
        story::track_update($state, $now);
        $this->assertSame(0, $state->slowupdates);
    }

    /**
     * Story 8: fixes are thanked, and a problem that comes back is remembered.
     */
    public function test_fixed_and_recurring(): void {
        $this->resetAfterTest();
        $start = $this->at('2026-03-10 12:00')->getTimestamp();
        $state = $this->checked_state($start);
        $embed = $this->check_problem('core_embed', 'Allow EMBED and OBJECT');
        $riskbackup = $this->check_problem('core_riskbackup', 'Backup of user data');

        story::track_problems($state, [], [$embed, $riskbackup], $start);
        story::track_problems($state, [$embed, $riskbackup], [$riskbackup], $start + 2 * DAYSECS + HOURSECS);
        $fixed = story::last_event($state, 'fixed');
        $this->assertSame(['name' => 'Security check: Allow EMBED and OBJECT', 'days' => 2], $fixed['a']);
        $this->assertSame(
            'Thank you for fixing "Security check: Allow EMBED and OBJECT"! That took 2 days.',
            story::event_line($fixed, $this->at('2026-03-12 14:00'))
        );
        $this->assertCount(
            1,
            array_filter($state->events, fn($e) => $e['type'] === 'fixed'),
            'An ignored check (backup of user data) is never "fixed"'
        );

        $later = $this->at('2026-11-18 12:00')->getTimestamp();
        story::track_problems($state, [$riskbackup], [$embed], $later);
        $this->assertSame(
            '"Security check: Allow EMBED and OBJECT" again? Last time was in March 2026; you fixed it in 2 days.',
            story::speech($state, $this->at('2026-11-18 13:00'))
        );
    }

    /**
     * Story 8: streak milestones, the 100th day and birthdays.
     */
    public function test_milestones_and_birthday(): void {
        $this->resetAfterTest();
        $this->setTimezone('UTC');
        $start = $this->at('2026-11-01 12:00')->getTimestamp();
        $state = state::fresh();
        for ($day = 0; $day <= 7; $day++) {
            state::feed($state, $start + $day * DAYSECS);
            state::record($state, [], $start + $day * DAYSECS);
        }
        $this->assertSame(7, story::last_event($state, 'streak')['a']);
        $this->assertSame('7 healthy days in a row! Look at us.', story::speech($state, $this->at('2026-11-08 13:00')));

        $state = $this->checked_state($start);
        $state->born = $start - 100 * DAYSECS;
        story::track_age($state, $start);
        story::track_age($state, $start + DAYSECS);
        $this->assertCount(1, array_filter($state->events, fn($e) => $e['type'] === 'age100'));

        $state = $this->checked_state($start);
        $state->events = [];
        $state->born = $this->at('2024-11-18 09:00')->getTimestamp();
        $this->assertSame(2, story::birthday($state, $this->at('2026-11-18 15:00')));
        $this->assertSame('It\'s my birthday! 2 years together today.', story::speech($state, $this->at('2026-11-18 15:00')));
        $skin = ['hat' => true, 'bodynormal' => true];
        story::dress($skin, 'happy', $state, $this->at('2026-11-18 15:00'), false);
        $this->assertArrayHasKey('cake', $skin);
        $this->assertSame(0, story::birthday($state, $this->at('2026-11-19 15:00')));
    }

    /**
     * Story 9: seasons by hemisphere, and New Year's Day.
     */
    public function test_seasons_and_new_year(): void {
        $this->resetAfterTest();
        $state = $this->checked_state($this->at('2027-01-15 12:00')->getTimestamp());

        $skin = ['hat' => true, 'bodynormal' => true];
        story::dress($skin, 'happy', $state, $this->at('2027-01-15 12:00'), false);
        $this->assertArrayHasKey('beanie', $skin);
        $this->assertArrayNotHasKey('hat', $skin);

        set_config('hemisphere', 'south', 'block_sitepet');
        $skin = ['hat' => true, 'bodynormal' => true];
        story::dress($skin, 'happy', $state, $this->at('2027-01-15 12:00'), false);
        $this->assertArrayHasKey('sunglasses', $skin);
        $this->assertArrayHasKey('hat', $skin);

        set_config('hemisphere', 'none', 'block_sitepet');
        $skin = ['hat' => true, 'bodynormal' => true];
        story::dress($skin, 'happy', $state, $this->at('2027-01-15 12:00'), false);
        $this->assertSame(['hat' => true, 'bodynormal' => true], $skin);

        // Only a happy pet dresses up.
        set_config('hemisphere', 'north', 'block_sitepet');
        $skin = ['scarf' => true, 'bodynormal' => true];
        story::dress($skin, 'cold', $state, $this->at('2027-01-15 12:00'), true);
        $this->assertSame(['scarf' => true, 'bodynormal' => true], $skin);

        // New Year's Day keeps the party hat.
        $skin = ['hat' => true, 'bodynormal' => true];
        story::dress($skin, 'happy', $state, $this->at('2027-01-01 12:00'), false);
        $this->assertArrayHasKey('hat', $skin);
        $this->assertSame('Happy new year! Same again this year?', story::speech($state, $this->at('2027-01-01 12:00')));
    }

    /**
     * Story 10: the weekly diary goes to every admin, with the week's news and what is still wrong.
     */
    public function test_weekly_diary(): void {
        $this->resetAfterTest();
        $now = time();
        $state = $this->checked_state($now);
        $state->recent = [
            ['day' => '20261112', 'worst' => 0, 'healthy' => true],
            ['day' => '20261113', 'worst' => 3, 'healthy' => false],
            ['day' => '20261114', 'worst' => 0, 'healthy' => true],
        ];
        story::add_event($state, 'cronoutage', $now - 2 * DAYSECS, 3 * HOURSECS);
        story::add_event($state, 'fixed', $now - DAYSECS, ['name' => 'Security check: Password policy', 'days' => 3]);
        story::add_event($state, 'record', $now - 10 * DAYSECS, 99);
        $state->problems = [$this->check_problem('core_embed', 'Allow EMBED and OBJECT')];

        [$subject, $plain, $html] = story::diary($state, $now);
        $this->assertSame('Byte\'s week', $subject);
        $this->assertStringContainsString('- 2 of 3 days were healthy.', $plain);
        $this->assertStringContainsString('Cron stopped for 3 hours', $plain);
        $this->assertStringContainsString('You fixed "Security check: Password policy" (it took 3 days).', $plain);
        $this->assertStringNotContainsString('Record day', $plain, 'Older than a week');
        $this->assertStringContainsString('Still wrong: Security check: Allow EMBED and OBJECT', $plain);
        $this->assertStringContainsString('See you next week! Byte', $plain);
        $this->assertStringContainsString('&quot;Security check: Password policy&quot;', $html);

        $sink = $this->redirectMessages();
        $this->assertSame(1, \block_sitepet\task\send_diary::send($state, $now));
        $messages = $sink->get_messages();
        $this->assertSame('diary', $messages[0]->eventtype);
        $this->assertSame('Byte\'s week', $messages[0]->subject);

        // Switched off: the task sends nothing.
        $sink->clear();
        state::save($state);
        set_config('diary', 0, 'block_sitepet');
        $this->expectOutputRegex('/diary is switched off/');
        (new \block_sitepet\task\send_diary())->execute();
        $this->assertCount(0, $sink->get_messages());
    }

    /**
     * Story 14: problems explained in plain words: the check's own, the report's, or the direct problem's.
     */
    public function test_explanations(): void {
        $this->assertStringStartsWith('Without secure cookies', story::explanation(
            $this->check_problem('core_cookiesecure', 'Secure cookies')
        ));
        $this->assertStringStartsWith('Moodle\'s security report flagged this', story::explanation(
            $this->check_problem('local_something_check', 'Something')
        ));
        $this->assertStringStartsWith('Developer debugging slows Moodle down', story::explanation(
            ['stringid' => 'debugging', 'source' => 'debugging']
        ));
        $this->assertSame('', story::explanation(['stringid' => 'nosuchthing', 'source' => 'x']));
    }

    /**
     * The task's check-up runs every story without errors and stamps the pet's birth.
     */
    public function test_after_checkup_runs(): void {
        $this->resetAfterTest();
        $now = time();
        $state = state::fresh();
        state::record($state, [], $now);
        story::after_checkup($state, [], [], $now);
        $this->assertSame($now, $state->born);
        $this->assertSame($now, $state->activetime);
        $this->assertGreaterThanOrEqual(0, $state->activecount);
    }
}
