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

$string['activechecks_defaultall'] = 'All';
$string['activechecks_defaultexcept'] = 'All except {$a}';
$string['activechecks_desc'] = 'Ticked checks are active: the pet gets ill when they warn. Untick a check and the pet ignores it, whatever it reports.';
$string['activechecks_summary'] = '{$a->report}: {$a->active} of {$a->total} active';
$string['activechecksheading'] = 'Active checks';
$string['activechecksheading_desc'] = 'The pet reads the security, status and performance reports. Open a report below and untick any check the pet should ignore. Some checks warn on every normal site and can never be fixed, so they are off by default: Administrators, Backup of user data (any role besides admin that may back up user data) and XSS trusted users (every editing teacher).';
$string['alsosuffering'] = 'Also:';
$string['alt_bedridden'] = '{$a}, a small round creature, lies in bed under a blanket with a thermometer in its mouth.';
$string['alt_cold'] = '{$a}, a small round creature, shivers in a red scarf with a red nose.';
$string['alt_dizzy'] = '{$a}, a small round creature, has crossed-out eyes and stars swirling round its head.';
$string['alt_excited'] = '{$a}, a small round creature, dances from side to side with a big open grin while music notes bounce round it.';
$string['alt_extra_beanie'] = 'It wears a woolly hat for winter.';
$string['alt_extra_bubbles'] = 'Soap bubbles float round it after a bath.';
$string['alt_extra_cake'] = 'A birthday cake with a candle stands beside it.';
$string['alt_extra_confetti'] = 'Confetti flutters round it.';
$string['alt_extra_nightcap'] = 'It wears a nightcap.';
$string['alt_extra_sunglasses'] = 'It wears sunglasses.';
$string['alt_extra_sweat'] = 'A bead of nervous sweat runs down its head.';
$string['alt_fleas'] = '{$a}, a small round creature, frowns while fleas hop about on it.';
$string['alt_grumpy'] = '{$a}, a small round creature, scowls in a shabby, patched waistcoat.';
$string['alt_happy'] = '{$a}, a small round creature, beams and blushes under a little party hat.';
$string['alt_happynohat'] = '{$a}, a small round creature, beams and blushes.';
$string['alt_hungry'] = '{$a}, a small round creature, looks sadly at an empty bowl with its mouth open.';
$string['alt_sad'] = '{$a}, a small round creature, looks down sadly with a tear on its cheek.';
$string['alt_sluggish'] = '{$a}, a small round creature, looks overweight and half asleep.';
$string['alt_starving'] = '{$a}, a small round creature, looks thin and sad next to an empty bowl.';
$string['alt_tired'] = '{$a}, a small round creature, yawns with drooping eyes while Zs float up.';
$string['alt_tummyache'] = '{$a}, a small round creature, winces with sticking plasters on its tummy.';
$string['alt_waiting'] = '{$a}, a small round creature, waits calmly with a straight face.';
$string['checkinterval'] = 'Check-up interval';
$string['checkinterval_desc'] = 'How often the pet gets a full health check-up. The scheduled task runs on every cron run (each run is one feed); the check-up inside it only runs this often.';
$string['checks_performance'] = 'Performance checks';
$string['checks_security'] = 'Security checks';
$string['checks_status'] = 'Status checks';
$string['cond_bedridden'] = 'Bedridden';
$string['cond_cold'] = 'A cold';
$string['cond_dizzy'] = 'Dizzy';
$string['cond_excited'] = 'Excited';
$string['cond_fleas'] = 'Fleas';
$string['cond_grumpy'] = 'Grumpy';
$string['cond_hungry'] = 'Hungry';
$string['cond_sad'] = 'Sad';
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
$string['diary'] = 'Weekly diary';
$string['diary_age100'] = 'I turned 100 days old.';
$string['diary_bath'] = 'Every plugin was updated.';
$string['diary_cronoutage'] = 'Cron stopped for {$a->length} (back on {$a->date}).';
$string['diary_days'] = '{$a->healthy} of {$a->days} days were healthy.';
$string['diary_desc'] = 'Send site administrators the pet\'s diary every Monday morning: healthy days, what happened that week and what is still wrong.';
$string['diary_diskfreed'] = '{$a} of disk space was freed.';
$string['diary_fixed'] = 'You fixed "{$a->name}" (it took {$a->days} days).';
$string['diary_noproblems'] = 'Nothing is wrong right now.';
$string['diary_problems'] = 'Still wrong: {$a}';
$string['diary_record'] = 'Record day: {$a} people visited.';
$string['diary_recurring'] = '"{$a->name}" came back (last time it took {$a->days} days to fix).';
$string['diary_signoff_anxious'] = 'Please check on me soon. I worry. {$a}';
$string['diary_signoff_confident'] = 'Same again next week? Easy. {$a}';
$string['diary_signoff_eager'] = 'Any updates coming? I love updates! {$a}';
$string['diary_signoff_easygoing'] = 'See you next week! {$a}';
$string['diary_streak'] = '{$a} healthy days in a row.';
$string['diary_subject'] = '{$a}\'s week';
$string['diary_updated'] = 'You updated Moodle to {$a}.';
$string['diskfreemin'] = 'Minimum free disk space (%)';
$string['diskfreemin_desc'] = 'The pet is sluggish when less than this percentage of the data directory\'s disk is free. 0 turns the disk check off.';
$string['explain_auth_none_noauth'] = 'The "No authentication" plugin is on, so accounts using it can log in without a password.';
$string['explain_checkperformance'] = 'Moodle\'s performance report flagged this. The link shows what it found and how to fix it.';
$string['explain_checksecurity'] = 'Moodle\'s security report flagged this. The link shows what it found and how to fix it.';
$string['explain_checkstatus'] = 'Moodle\'s status report flagged this. The link shows what it found and how to fix it.';
$string['explain_core_antivirus'] = 'Virus scanning of uploaded files is set up but not working.';
$string['explain_core_cachejs'] = 'JavaScript caching is off, so browsers fetch the scripts again on every page.';
$string['explain_core_configrw'] = 'The web server can write to config.php, so anyone who breaks in could change how the site is set up. Make it read-only.';
$string['explain_core_cookiesecure'] = 'Without secure cookies, the login cookie can travel over plain HTTP, where someone on the network could copy it. Use HTTPS.';
$string['explain_core_crawlers'] = 'Search engines can enter the site as guests and index what guests can see.';
$string['explain_core_dbschema'] = 'The database structure differs from what this Moodle version expects.';
$string['explain_core_defaultuserrole'] = 'The role every logged-in user gets has risky permissions.';
$string['explain_core_designermode'] = 'Theme designer mode rebuilds the styles on every page, which makes the site slow. It is for theme development only.';
$string['explain_core_displayerrors'] = 'PHP errors are shown on screen, which can reveal file paths and settings.';
$string['explain_core_emailchangeconfirmation'] = 'Users can change their email address without confirming it, which makes taking over an account easier.';
$string['explain_core_embed'] = 'Users may embed objects such as Flash in their posts, which can carry harmful content.';
$string['explain_core_environment'] = 'The server does not meet all of this Moodle version\'s requirements.';
$string['explain_core_frontpagerole'] = 'The role used on the site home has risky permissions.';
$string['explain_core_guestrole'] = 'The guest role has risky permissions.';
$string['explain_core_openprofiles'] = 'Anyone can view user profiles without logging in.';
$string['explain_core_passwordpolicy'] = 'There is no password policy, so users can choose weak passwords.';
$string['explain_core_preventexecpath'] = 'The paths to programs Moodle runs can be changed from the admin pages. Set preventexecpath in config.php to lock them.';
$string['explain_core_publicpaths'] = 'Files that should stay private can be fetched from the web. The web server needs rules to block them.';
$string['explain_core_riskadmin'] = 'The list of site administrators, to check that nobody unexpected is one.';
$string['explain_core_riskbackup'] = 'Roles or users who can make backups that include people\'s personal data.';
$string['explain_core_riskxss'] = 'Users who can post content that is not filtered and could run scripts in other people\'s browsers. Normal for teachers.';
$string['explain_core_unsecuredataroot'] = 'The data directory may be reachable from the web, so uploaded files could be downloaded directly.';
$string['explain_core_upgradecheck'] = 'The site\'s code and database do not match: an upgrade needs to run.';
$string['explain_core_webcron'] = 'Anyone can start cron from the web, which can be used to slow the site down.';
$string['explain_corebehind'] = 'Every point release fixes security problems that become public when it comes out. Several behind means several known holes.';
$string['explain_coreupdate'] = 'Point releases fix bugs and security problems in the version you already run. They are usually safe to install.';
$string['explain_coreupdatewaiting'] = 'The fixes in it are public now. The longer it waits, the longer the site runs with known problems.';
$string['explain_croninfrequent'] = 'Cron runs, but with long gaps. Moodle expects it every minute; background jobs wait until the next run.';
$string['explain_cronnever'] = 'Cron runs Moodle\'s background jobs: sending email, cleaning up, running backups. Without it they pile up.';
$string['explain_cronstale'] = 'Cron runs Moodle\'s background jobs: sending email, cleaning up, running backups. Without it they pile up.';
$string['explain_debugging'] = 'Developer debugging slows Moodle down and fills the logs. Turn it off when you have finished testing.';
$string['explain_debuggingdisplay'] = 'Error details are shown on screen to everyone, which can reveal file paths and settings. Turn display off on a live site.';
$string['explain_diskspace'] = 'When the disk fills up, uploads, backups and caches fail. Delete old backups and files, or add space.';
$string['explain_logstore'] = 'A huge log table slows down reports and backups. Set a log lifetime so old entries are deleted.';
$string['explain_pluginupdates'] = 'Plugin updates often fix bugs and security problems, and keep plugins working with Moodle.';
$string['explain_tool_task_adhocqueue'] = 'Many one-off background jobs are waiting, so things like emails and course copies run late.';
$string['explain_tool_task_longrunningtasks'] = 'A background task has been running for a very long time and may be stuck.';
$string['explain_tool_task_maxfaildelay'] = 'A background task keeps failing, and Moodle retries it with longer and longer gaps.';
$string['explain_upgradepending'] = 'New code is in place but the database upgrade has not run. Until it does, the site may misbehave.';
$string['feedstoday'] = 'Cron feeds today';
$string['growdays'] = 'Healthy days to grow';
$string['growdays_desc'] = 'Each run of this many healthy days in a row makes the pet grow one stage.';
$string['growthheading'] = 'Growth';
$string['hemisphere'] = 'Hemisphere';
$string['hemisphere_desc'] = 'Where the site\'s people are, so the pet dresses for the right season: a woolly hat in winter, sunglasses on summer days.';
$string['hemisphere_none'] = 'No seasons (no seasonal clothes)';
$string['hemisphere_north'] = 'Northern';
$string['hemisphere_south'] = 'Southern';
$string['input_cron'] = 'Cron (hungry, starving)';
$string['input_debugging'] = 'Debugging left on (dizzy)';
$string['input_performance'] = 'Performance checks (tired)';
$string['input_plugins'] = 'Plugin updates available (fleas)';
$string['input_resources'] = 'Disk space and log store size (sluggish)';
$string['input_security'] = 'Security checks (a cold, bedridden)';
$string['input_status'] = 'Other status checks (a cold, bedridden)';
$string['input_tasks'] = 'Failed or stuck tasks (tummy ache)';
$string['input_upgrades'] = 'Pending upgrade or newer point releases of this Moodle version (excited, then sad, grumpy or a cold)';
$string['inputs'] = 'Health inputs';
$string['inputs_desc'] = 'Which signals count towards the pet\'s health.';
$string['inputsheading'] = 'What the pet notices';
$string['lastcheckup'] = 'Last check-up {$a} ago';
$string['lastcheckupjustnow'] = 'Last check-up just now';
$string['logmaxrows'] = 'Log store size limit (rows)';
$string['logmaxrows_desc'] = 'The pet is sluggish when the standard log holds more than about this many rows. 0 turns the log check off.';
$string['messageprovider:diary'] = 'The site pet\'s weekly diary';
$string['messageprovider:newrelease'] = 'A new Moodle release is out';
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
$string['personality'] = 'Personality';
$string['personalityheading'] = 'Personality';
$string['petname'] = 'Pet name';
$string['petname_desc'] = 'The name the pet answers to.';
$string['pluginname'] = 'Site pet';
$string['privacy:metadata:github'] = 'To hear about new Moodle releases, the site pet asks GitHub (api.github.com) for the release tags of the public repository moodle/moodle. No personal data is sent: no user, no site address and no other site data. Like any web request, it shows GitHub the server\'s network address. The plugin itself stores no personal data, only site-level health information and the versions seen; notifications to administrators are stored by the core messaging system.';
$string['privacy:metadata:github:branch'] = 'The Moodle version branch this site runs (for example 5.3), in the address of the request.';
$string['privacy:metadata:github:repository'] = 'The name of the public repository asked about, always moodle/moodle.';
$string['privacy:metadata:github:useragent'] = 'The fixed text "Moodle block_sitepet" as the request\'s user agent, which names neither the site nor a user.';
$string['problem_checkperformance'] = 'Performance check: {$a}';
$string['problem_checksecurity'] = 'Security check: {$a}';
$string['problem_checkstatus'] = 'Status check: {$a}';
$string['problem_corebehind'] = 'This site is {$a->behind} point releases behind on its Moodle version; the newest is {$a->release}';
$string['problem_coreupdate'] = 'A newer release of this Moodle version is out: {$a}. Update time!';
$string['problem_coreupdatewaiting'] = 'A newer release of this Moodle version has waited {$a->days} days for an update: {$a->release}';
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
$string['releaseannounce'] = 'Hey! Moodle {$a} is out! You might want to upgrade.';
$string['releasebody'] = '{$a->name} here. Hey! Moodle {$a->version} is out! You might want to upgrade.

This site runs Moodle {$a->running}.

Release notes: {$a->notes}';
$string['releaseintro'] = '{$a->name} here. Hey! Moodle {$a->version} is out! You might want to upgrade. This site runs Moodle {$a->running}.';
$string['releasenotes'] = 'Moodle {$a} release notes';
$string['releasenoteslink'] = 'What\'s new in {$a}';
$string['releasesubject'] = 'Hey! Moodle {$a} is out!';
$string['releasewatchfrequency'] = 'Check for new Moodle releases';
$string['releasewatchfrequency_desc'] = 'How often the pet asks GitHub (api.github.com) whether moodle/moodle has a new release on this site\'s own branch: a site on 5.3 hears only about 5.3.x, and betas and release candidates are ignored. Site administrators get a notification and the pet announces the release in the block until the site is upgraded. Each check is one request, and only the public name moodle/moodle and the branch are sent. The pet never makes more than {$a} requests an hour, whatever the scheduled task\'s timing is set to, which leaves the rest of GitHub\'s limit (60 an hour per server address) for other software. Choose Never if this server cannot reach GitHub.';
$string['releasewatchheading'] = 'New Moodle releases';
$string['releasewatchlog_announced'] = 'Moodle {$a} already announced.';
$string['releasewatchlog_capped'] = 'Release watch: {$a} GitHub requests in the last hour; skipped.';
$string['releasewatchlog_first'] = 'Release watch: first look at Moodle {$a->branch} ({$a->count} release(s)); {$a->said}';
$string['releasewatchlog_httperror'] = 'Release watch: GitHub answered HTTP {$a}; will try again next time.';
$string['releasewatchlog_new'] = 'Release watch: new Moodle release(s) {$a->versions}; {$a->said}';
$string['releasewatchlog_nobranch'] = 'Release watch: the site branch is unknown.';
$string['releasewatchlog_nonew'] = 'Release watch: no new Moodle {$a->branch} release; {$a->said}';
$string['releasewatchlog_notdue'] = 'Release watch: no check due.';
$string['releasewatchlog_notfound'] = 'Release watch: GitHub says {$a} was not found (HTTP 404); will try again next time.';
$string['releasewatchlog_nothingnewer'] = 'nothing newer than {$a}.';
$string['releasewatchlog_notified'] = 'Moodle {$a->newest} is newer than {$a->running}; {$a->sent} notification(s) sent.';
$string['releasewatchlog_off'] = 'Release watch is off.';
$string['releasewatchlog_paused'] = 'Release watch: GitHub asked us to wait until {$a}.';
$string['releasewatchlog_ratelimit'] = 'Release watch: GitHub rate limit (HTTP {$a->status}); paused until {$a->until}.';
$string['releasewatchlog_unexpected'] = 'Release watch: GitHub sent something unexpected; will try again next time.';
$string['releasewatchlog_unreachable'] = 'Release watch: could not reach GitHub ({$a}); will try again next time.';
$string['releasewatchstatus_httperror'] = 'Last check {$a->time}: GitHub answered with an error (HTTP {$a->detail}). Failed checks in a row: {$a->failures}.';
$string['releasewatchstatus_none'] = 'Not checked yet.';
$string['releasewatchstatus_off'] = 'Release checks are off.';
$string['releasewatchstatus_ok'] = 'Last check {$a->time}: OK. The newest Moodle {$a->branch} release on GitHub is {$a->newest}; this site runs {$a->running}.';
$string['releasewatchstatus_oknone'] = 'Last check {$a->time}: OK. GitHub has no Moodle {$a->branch} release yet.';
$string['releasewatchstatus_ratelimit'] = 'Last check {$a->time}: GitHub asked for a pause (HTTP {$a->detail}); the next check is after {$a->until}.';
$string['releasewatchstatus_unexpected'] = 'Last check {$a->time}: GitHub sent something unexpected. Failed checks in a row: {$a->failures}.';
$string['releasewatchstatus_unreachable'] = 'Last check {$a->time}: could not reach GitHub ({$a->detail}). Failed checks in a row: {$a->failures}.';
$string['releasewatchwarning'] = '{$a->name} can\'t check GitHub for new Moodle releases: the last {$a->failures} checks failed.';
$string['releasewatchwarninglink'] = 'Release check settings';
$string['say_age100'] = 'I\'m 100 days old today!';
$string['say_anxious1'] = 'Is everything all right? It feels like something is about to break.';
$string['say_anxious2'] = 'I checked the security report twice today. Just in case.';
$string['say_anxious3'] = 'Was that a flea? I think I saw a flea.';
$string['say_bath'] = 'Bath time! Every plugin is up to date and the fleas are gone.';
$string['say_birthday'] = 'It\'s my birthday! One year together today.';
$string['say_birthdays'] = 'It\'s my birthday! {$a} years together today.';
$string['say_confident1'] = 'Healthy again. Obviously.';
$string['say_confident2'] = 'Two weeks without a sniffle. I could run this site myself.';
$string['say_confident3'] = 'Other sites wish they were this tidy.';
$string['say_cronoutage'] = 'You forgot to feed me for {$a}... I\'m keeping an eye on you.';
$string['say_diskfreed'] = 'I lost {$a}! I feel so light!';
$string['say_eager1'] = 'Any updates today? I love updates.';
$string['say_eager2'] = 'I keep checking for new releases. Is that weird?';
$string['say_eager3'] = 'Last time you updated so quickly. Best day ever.';
$string['say_easygoing1'] = 'All quiet. Nice.';
$string['say_easygoing2'] = 'Thanks for looking after me.';
$string['say_easygoing3'] = 'Just sitting here, being a pet.';
$string['say_fixed'] = 'Thank you for fixing "{$a->name}"! That took {$a->days} days.';
$string['say_fixedday'] = 'Thank you for fixing "{$a->name}"! That took a day.';
$string['say_fixedfast'] = 'Thank you for fixing "{$a->name}"! That was quick.';
$string['say_fleasnag'] = 'These fleas have been with me for {$a} days. Please?';
$string['say_forgiven'] = 'A whole week of regular meals. Fine, I forgive you for the cron thing.';
$string['say_latenight'] = 'Go to bed. I\'ll watch the site.';
$string['say_morning'] = 'Good morning! *stretches*';
$string['say_newyear'] = 'Happy new year! Same again this year?';
$string['say_quiet'] = 'Quiet in here... where is everyone?';
$string['say_record'] = 'Record day! {$a} people visited. Party!';
$string['say_recurring'] = '"{$a->name}" again? Last time was in {$a->when}; you fixed it in {$a->days} days.';
$string['say_streak'] = '{$a} healthy days in a row! Look at us.';
$string['say_taskfailing'] = '"{$a->task}" has given me a tummy ache for {$a->days} days in a row.';
$string['say_unwell1'] = 'I could do with a little help. Click me to see why.';
$string['say_unwell2'] = 'Something needs your attention. Click me for the list.';
$string['say_unwell3'] = 'I\'ve felt better. Click me to see what would help.';
$string['say_updatedquick'] = 'You updated to {$a}! I knew you would.';
$string['say_updatedslow'] = 'You updated to {$a}. Finally. I\'m not crying, you\'re crying.';
$string['says'] = 'Says:';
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
$string['status_aheadofgame'] = '{$a->name} is ready to get ahead of the game: Moodle {$a->version} is out!';
$string['status_bedridden'] = '{$a} is bedridden.';
$string['status_cold'] = '{$a} has a cold.';
$string['status_dizzy'] = '{$a} is dizzy.';
$string['status_excited'] = '{$a} is dancing: "Update time, update time, update time!"';
$string['status_fleas'] = '{$a} has fleas.';
$string['status_grumpy'] = '{$a} is grumpy.';
$string['status_happy'] = '{$a} is happy.';
$string['status_hungry'] = '{$a} is hungry.';
$string['status_sad'] = '{$a} is sad: "I was so excited about you updating last week, and then you didn\'t. Don\'t you like updating any more?"';
$string['status_sluggish'] = '{$a} is sluggish.';
$string['status_starving'] = '{$a} is starving!';
$string['status_tired'] = '{$a} is tired.';
$string['status_tummyache'] = '{$a} has a tummy ache.';
$string['status_waiting'] = '{$a} is waiting for a check-up.';
$string['streak'] = 'Healthy streak';
$string['streakday'] = '{$a} day';
$string['streakdays'] = '{$a} days';
$string['taskcheckhealth'] = 'Site pet health check-up';
$string['tasksenddiary'] = 'Site pet weekly diary';
$string['taskwatchreleases'] = 'Watch for new Moodle releases';
$string['thresholdsheading'] = 'Thresholds';
$string['trait_anxious'] = 'Anxious';
$string['trait_confident'] = 'Confident';
$string['trait_eager'] = 'Eager';
$string['trait_easygoing'] = 'Easy-going';
