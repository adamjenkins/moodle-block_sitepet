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

namespace block_sitepet\output;

use block_sitepet\local\health;
use block_sitepet\local\notifier;
use block_sitepet\local\releasewatch;
use block_sitepet\local\state;
use block_sitepet\local\story;

/**
 * The pet as shown in the block.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pet implements \renderable, \templatable {
    /** @var array How each condition looks: eyes, mouth, body shape and extras. */
    const LOOKS = [
        'happy' => ['eyes' => 'happy', 'mouth' => 'smile', 'body' => 'normal', 'extras' => ['hat', 'blush']],
        'waiting' => ['eyes' => 'open', 'mouth' => 'flat', 'body' => 'normal', 'extras' => []],
        'hungry' => ['eyes' => 'sad', 'mouth' => 'open', 'body' => 'normal', 'extras' => ['bowl']],
        'starving' => ['eyes' => 'sad', 'mouth' => 'open', 'body' => 'thin', 'extras' => ['bowl']],
        'bedridden' => ['eyes' => 'closed', 'mouth' => 'frown', 'body' => 'normal', 'extras' => ['bed', 'thermometer']],
        'cold' => ['eyes' => 'sad', 'mouth' => 'flat', 'body' => 'normal', 'extras' => ['scarf', 'rednose']],
        'tummyache' => ['eyes' => 'closed', 'mouth' => 'wavy', 'body' => 'normal', 'extras' => ['plaster']],
        'dizzy' => ['eyes' => 'dizzy', 'mouth' => 'wavy', 'body' => 'normal', 'extras' => ['stars']],
        'grumpy' => ['eyes' => 'angry', 'mouth' => 'frown', 'body' => 'normal', 'extras' => ['shabby']],
        'fleas' => ['eyes' => 'open', 'mouth' => 'wavy', 'body' => 'normal', 'extras' => ['fleas']],
        'sluggish' => ['eyes' => 'half', 'mouth' => 'flat', 'body' => 'wide', 'extras' => []],
        'tired' => ['eyes' => 'half', 'mouth' => 'open', 'body' => 'normal', 'extras' => ['zzz']],
        'sad' => ['eyes' => 'sad', 'mouth' => 'frown', 'body' => 'normal', 'extras' => ['tear']],
        'excited' => ['eyes' => 'happy', 'mouth' => 'open', 'body' => 'normal', 'extras' => ['notes', 'blush']],
    ];

    /** @var string[] Badge class per severity. */
    const BADGES = [1 => 'text-bg-secondary', 2 => 'text-bg-info', 3 => 'text-bg-warning', 4 => 'text-bg-danger'];

    /** @var \stdClass stored state */
    protected $state;

    /** @var array[] problems recomputed for this render (cron, debugging) */
    protected $live;

    /** @var int render time */
    protected $now;

    /**
     * Constructor.
     *
     * @param \stdClass $state stored state
     * @param array[] $live live problems (they replace stored ones from the same source)
     * @param int $now render time
     */
    public function __construct(\stdClass $state, array $live, int $now) {
        $this->state = $state;
        $this->live = $live;
        $this->now = $now;
    }

    /**
     * The skin template to draw the pet with (templates/skins/<skin>.mustache).
     *
     * @return string
     */
    public function get_skin(): string {
        $skin = clean_param((string)get_config('block_sitepet', 'skin'), PARAM_ALPHANUMEXT);
        return $skin === '' ? 'default' : $skin;
    }

    /**
     * Current problems: stored ones, with the live sources replaced by their fresh values.
     *
     * @return array[]
     */
    public function get_problems(): array {
        $inputs = health::enabled_inputs();
        // Checks ignored since the last check-up drop out at once.
        $ignored = health::ignored_checks();
        $problems = [];
        foreach ($this->state->problems as $problem) {
            if (in_array($problem['source'], ['cron', 'debugging']) || !in_array($problem['input'] ?? '', $inputs)) {
                continue;
            }
            if (in_array($problem['source'], $ignored)) {
                continue;
            }
            if (!isset(self::LOOKS[$problem['condition'] ?? ''])) {
                // Stored by an older version with a condition that no longer exists; the next check-up replaces it.
                continue;
            }
            $problems[] = $problem;
        }
        return health::sort(array_merge($problems, $this->live));
    }

    /**
     * Template data.
     *
     * @param \renderer_base $output renderer
     * @return \stdClass
     */
    public function export_for_template(\renderer_base $output) {
        $problems = $this->get_problems();
        [$condition, $severity, $others] = health::summarise($problems);
        if ($condition === null) {
            $condition = $this->state->timechecked ? 'happy' : 'waiting';
        }
        $name = notifier::pet_name();
        $release = releasewatch::announcement();
        $statustext = null;
        if ($condition === 'happy' && $release !== null) {
            // A newer release on GitHub: a well pet dances instead of just being happy (owner, 2026-12-07).
            $condition = 'excited';
            $statustext = get_string('status_aheadofgame', 'block_sitepet', (object)['name' => $name, 'version' => $release]);
        }
        $releasewarning = releasewatch::warning();
        $stage = (int)$this->state->stage;

        $list = [];
        foreach ($problems as $problem) {
            $list[] = [
                'text' => notifier::problem_text($problem),
                'severity' => (int)$problem['severity'],
                'severitylabel' => get_string('severity_' . (int)$problem['severity'], 'block_sitepet'),
                'badgeclass' => self::BADGES[(int)$problem['severity']] ?? 'text-bg-secondary',
                'conditionlabel' => get_string('cond_' . $problem['condition'], 'block_sitepet'),
                'url' => (new \moodle_url($problem['url']))->out(false),
                'explain' => story::explanation($problem),
            ];
        }

        $indicators = [];
        foreach ($others as $other) {
            $indicators[] = ['condition' => $other, 'label' => get_string('cond_' . $other, 'block_sitepet')];
        }

        $recent = [];
        $tz = \core_date::get_server_timezone_object();
        foreach ($this->state->recent as $day) {
            $date = \DateTimeImmutable::createFromFormat('!Ymd', (string)$day['day'], $tz);
            if (!$date) {
                continue;
            }
            $label = userdate($date->getTimestamp() + 12 * HOURSECS, get_string('strftimedateshort', 'langconfig'));
            $recent[] = [
                'healthy' => !empty($day['healthy']),
                'text' => get_string(!empty($day['healthy']) ? 'dayhealthy' : 'dayunwell', 'block_sitepet', $label),
            ];
        }

        $streak = (int)$this->state->streak;
        $look = self::LOOKS[$condition];
        $skin = [
            'condition' => $condition,
            'width' => 140 + 20 * ($stage - 1),
            'height' => (int)round((140 + 20 * ($stage - 1)) * 7 / 8),
            'eyes' . $look['eyes'] => true,
            'mouth' . $look['mouth'] => true,
            'body' . $look['body'] => true,
            'shell' => $stage === 1,
            'ears' => $stage >= 2,
            'tail' => $stage >= 3,
            'bowtie' => $stage >= 4,
        ];
        foreach ($look['extras'] as $extra) {
            $skin[$extra] = true;
        }
        $local = (new \DateTimeImmutable('@' . $this->now))->setTimezone(\core_date::get_user_timezone_object());
        if ($this->state->timechecked) {
            story::dress($skin, $condition, $this->state, $local, !empty($list));
        }
        $trait = story::get_trait($this->state);
        $speech = $this->state->timechecked ? story::speech($this->state, $local, !empty($list)) : '';

        // The text alternative follows what the pet is wearing.
        $alt = get_string(
            $condition === 'happy' && empty($skin['hat']) ? 'alt_happynohat' : 'alt_' . $condition,
            'block_sitepet',
            $name
        );
        foreach (['nightcap', 'beanie', 'sunglasses', 'sweat', 'cake', 'bubbles', 'confetti'] as $extra) {
            if (!empty($skin[$extra])) {
                $alt .= ' ' . get_string('alt_extra_' . $extra, 'block_sitepet');
            }
        }

        return (object)[
            'domid' => \html_writer::random_id('block_sitepet'),
            'condition' => $condition,
            'trait' => $trait,
            'traittext' => get_string('trait_' . $trait, 'block_sitepet'),
            'speech' => $speech,
            'severity' => $severity,
            'name' => $name,
            'statustext' => $statustext ?? get_string('status_' . $condition, 'block_sitepet', $name),
            'alttext' => $alt,
            'skin' => $skin,
            'hasproblems' => !empty($list),
            'problemcount' => count($list),
            'problems' => $list,
            'hasindicators' => !empty($indicators),
            'indicators' => $indicators,
            'stagetext' => get_string('stage_' . $stage, 'block_sitepet'),
            'streak' => $streak,
            'streaktext' => get_string($streak === 1 ? 'streakday' : 'streakdays', 'block_sitepet', $streak),
            'feedstoday' => (int)$this->state->feedstoday,
            'checkedtext' => $this->checked_text(),
            'hasrecent' => !empty($recent),
            'recent' => $recent,
            'hasrelease' => $release !== null,
            'releasetext' => $release === null ? '' : get_string('releaseannounce', 'block_sitepet', $release),
            'releaseurl' => $release === null ? '' : releasewatch::notes_url($release)->out(false),
            'releaselinktext' => $release === null ? '' : get_string('releasenoteslink', 'block_sitepet', $release),
            'hasreleasewarning' => $releasewarning !== null,
            'releasewarningtext' => (string)$releasewarning,
            'releasewarningurl' => $releasewarning !== null && has_capability('moodle/site:config', \context_system::instance())
                ? releasewatch::settings_url()->out(false) : '',
            'releasewarninglinktext' => get_string('releasewatchwarninglink', 'block_sitepet'),
        ];
    }

    /**
     * When the last check-up ran, in words.
     *
     * @return string
     */
    protected function checked_text(): string {
        if (empty($this->state->timechecked)) {
            return get_string('nocheckupyet', 'block_sitepet');
        }
        $ago = $this->now - (int)$this->state->timechecked;
        if ($ago < MINSECS) {
            // Core's format_time() says "now" for 0 seconds, which would read "now ago".
            return get_string('lastcheckupjustnow', 'block_sitepet');
        }
        return get_string('lastcheckup', 'block_sitepet', format_time($ago));
    }
}
