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

/**
 * Language strings for block_sitepet.
 *
 * @package    block_sitepet
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['alsosuffering'] = 'Also:';
$string['alt_bedridden'] = '{$a}, a small round creature, lies in bed under a blanket with a thermometer in its mouth.';
$string['alt_cold'] = '{$a}, a small round creature, shivers in a red scarf with a red nose.';
$string['alt_dizzy'] = '{$a}, a small round creature, has crossed-out eyes and stars swirling round its head.';
$string['alt_fleas'] = '{$a}, a small round creature, frowns while fleas hop about on it.';
$string['alt_grumpy'] = '{$a}, a small round creature, scowls in a shabby, patched waistcoat.';
$string['alt_happy'] = '{$a}, a small round creature, beams and blushes under a little party hat.';
$string['alt_hungry'] = '{$a}, a small round creature, looks sadly at an empty bowl with its mouth open.';
$string['alt_sluggish'] = '{$a}, a small round creature, looks overweight and half asleep.';
$string['alt_starving'] = '{$a}, a small round creature, looks thin and sad next to an empty bowl.';
$string['alt_tired'] = '{$a}, a small round creature, yawns with drooping eyes while Zs float up.';
$string['alt_tummyache'] = '{$a}, a small round creature, winces with sticking plasters on its tummy.';
$string['alt_waiting'] = '{$a}, a small round creature, waits calmly with a straight face.';
$string['checkinterval'] = 'Check-up interval';
$string['checkinterval_desc'] = 'How often the pet gets a full health check-up. The scheduled task runs on every cron run (each run is one feed); the check-up inside it only runs this often.';
$string['cond_bedridden'] = 'Bedridden';
$string['cond_cold'] = 'A cold';
$string['cond_dizzy'] = 'Dizzy';
$string['cond_fleas'] = 'Fleas';
$string['cond_grumpy'] = 'Grumpy';
$string['cond_hungry'] = 'Hungry';
$string['cond_sluggish'] = 'Sluggish';
$string['cond_starving'] = 'Starving';
$string['cond_tired'] = 'Tired';
$string['cond_tummyache'] = 'Tummy ache';
$string['cronhungry'] = 'Hungry after';
$string['cronhungry_desc'] = 'The pet is hungry when cron has not started for this long, or when the last gap between two cron runs was this long.';
$string['cronstarving'] = 'Starving after';
$string['cronstarving_desc'] = 'The pet is starving (critical) when cron has not started for this long.';
$string['dayhealthy'] = '{$a}: healthy';
$string['dayunwell'] = '{$a}: unwell';
$string['defaultpetname'] = 'Byte';
$string['diskfreemin'] = 'Minimum free disk space (%)';
$string['diskfreemin_desc'] = 'The pet is sluggish when less than this percentage of the data directory\'s disk is free. 0 turns the disk check off.';
$string['feedstoday'] = 'Cron feeds today';
$string['growdays'] = 'Healthy days to grow';
$string['growdays_desc'] = 'Each run of this many healthy days in a row makes the pet grow one stage.';
$string['growthheading'] = 'Growth';
$string['input_cron'] = 'Cron (hungry, starving)';
$string['input_debugging'] = 'Debugging left on (dizzy)';
$string['input_performance'] = 'Performance checks (tired)';
$string['input_plugins'] = 'Plugin updates available (fleas)';
$string['input_resources'] = 'Disk space and log store size (sluggish)';
$string['input_security'] = 'Security checks (a cold, bedridden)';
$string['input_status'] = 'Other status checks (a cold, bedridden)';
$string['input_tasks'] = 'Failed or stuck tasks (tummy ache)';
$string['input_upgrades'] = 'Pending upgrade or newer Moodle release (grumpy)';
$string['inputs'] = 'Health inputs';
$string['inputs_desc'] = 'Which signals count towards the pet\'s health.';
$string['inputsheading'] = 'What the pet notices';
$string['lastcheckup'] = 'Last check-up {$a} ago';
$string['lastcheckupjustnow'] = 'Last check-up just now';
$string['logmaxrows'] = 'Log store size limit (rows)';
$string['logmaxrows_desc'] = 'The pet is sluggish when the standard log holds more than about this many rows. 0 turns the log check off.';
$string['messageprovider:petill'] = 'The site pet is ill';
$string['nocheckupyet'] = 'Waiting for the first check-up (it runs with cron).';
$string['notify'] = 'Notify administrators';
$string['notify_desc'] = 'Send site administrators a notification when the pet becomes ill (a serious or critical problem).';
$string['notifybody'] = '{$a->name} is feeling poorly. These problems need attention:

{$a->problems}

Visit {$a->name} on your Dashboard: {$a->url}';
$string['notifycontexturlname'] = 'Dashboard';
$string['notifyheading'] = 'Notifications';
$string['notifyintro'] = '{$a} is feeling poorly. These problems need attention:';
$string['notifysubject'] = 'Your Moodle is feeling poorly: {$a} is ill';
$string['notifythrottle'] = 'Notify at most once every';
$string['notifythrottle_desc'] = 'However often the pet falls ill, administrators are notified no more often than this.';
$string['petname'] = 'Pet name';
$string['petname_desc'] = 'The name the pet answers to.';
$string['pluginname'] = 'Site pet';
$string['privacy:metadata'] = 'The site pet block stores only site-level health information, no personal data. Notifications to administrators are stored by the core messaging system.';
$string['problem_checkperformance'] = 'Performance check: {$a}';
$string['problem_checksecurity'] = 'Security check: {$a}';
$string['problem_checkstatus'] = 'Status check: {$a}';
$string['problem_coreupdate'] = 'A newer Moodle release is available: {$a}';
$string['problem_croninfrequent'] = 'Cron runs too rarely (last gap {$a})';
$string['problem_cronnever'] = 'Cron has never run';
$string['problem_cronstale'] = 'Cron last ran {$a} ago';
$string['problem_debugging'] = 'Developer debugging is on';
$string['problem_debuggingdisplay'] = 'Developer debugging is on and messages are displayed';
$string['problem_diskspace'] = 'Only {$a}% of the data directory disk is free';
$string['problem_logstore'] = 'The standard log holds about {$a} rows';
$string['problem_pluginupdates'] = 'Plugin updates available: {$a}';
$string['problem_upgradepending'] = 'A Moodle upgrade is pending';
$string['recentdays'] = 'Recent days:';
$string['severity_1'] = 'Minor';
$string['severity_2'] = 'Moderate';
$string['severity_3'] = 'Serious';
$string['severity_4'] = 'Critical';
$string['showproblems'] = 'Show what is wrong ({$a})';
$string['shrinkdays'] = 'Unwell days to shrink';
$string['shrinkdays_desc'] = 'Each run of this many unwell days in a row makes the pet shrink back one stage. It never shrinks below a hatchling and never dies.';
$string['sitepet:addinstance'] = 'Add a new site pet block';
$string['sitepet:myaddinstance'] = 'Add a new site pet block to the Dashboard';
$string['sitepet:view'] = 'View the site pet and the site health problems';
$string['stage'] = 'Stage';
$string['stage_1'] = 'Hatchling';
$string['stage_2'] = 'Youngster';
$string['stage_3'] = 'Grown-up';
$string['stage_4'] = 'Elder';
$string['status_bedridden'] = '{$a} is bedridden.';
$string['status_cold'] = '{$a} has a cold.';
$string['status_dizzy'] = '{$a} is dizzy.';
$string['status_fleas'] = '{$a} has fleas.';
$string['status_grumpy'] = '{$a} is grumpy.';
$string['status_happy'] = '{$a} is happy.';
$string['status_hungry'] = '{$a} is hungry.';
$string['status_sluggish'] = '{$a} is sluggish.';
$string['status_starving'] = '{$a} is starving!';
$string['status_tired'] = '{$a} is tired.';
$string['status_tummyache'] = '{$a} has a tummy ache.';
$string['status_waiting'] = '{$a} is waiting for a check-up.';
$string['streak'] = 'Healthy streak';
$string['streakday'] = '{$a} day';
$string['streakdays'] = '{$a} days';
$string['taskcheckhealth'] = 'Site pet health check-up';
$string['thresholdsheading'] = 'Thresholds';
