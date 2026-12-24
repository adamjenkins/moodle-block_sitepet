# Site pet block (block_sitepet)

A virtual pet for site administrators that reflects the health of the Moodle site. It
gets hungry, ill or grumpy when housekeeping slips, and happy (with a little hat) when
everything is fine. Click the pet to see each problem, with a link to the admin page where
it can be fixed.

## Requirements

Moodle 5.2 or 5.3. No other plugins. The only outside service is api.github.com, asked about
new Moodle releases (see *New Moodle releases*; set the frequency to Never to turn it off).

## Installation

Copy the plugin to `blocks/sitepet` (under `public/` on Moodle 5.1 and later) and visit
*Site administration > Notifications*, or install it with Composer:

    composer require adamjenkins/moodle-block_sitepet

## What the pet notices

| Signal | Condition |
|---|---|
| Cron not run recently / runs too rarely | Hungry, then starving |
| Failed or stuck scheduled and ad-hoc tasks (Check API `tool_task_*`) | Tummy ache |
| Security check warnings and errors (except the checks ignored in the settings, see below) | A cold |
| Any critical security or status check | Bedridden |
| Developer debugging left on | Dizzy, with swirling stars |
| Pending upgrade | Grumpy, in shabby clothes |
| One point release behind on the site's own Moodle branch (5.2.4 while 5.2.5 is out), or only a newer weekly build: the first week after the pet noticed it | Excited: dances to music notes, "Update time, update time, update time!" |
| The same, after that week | Sad, with a tear: "Don't you like updating any more?" |
| Two point releases behind | Grumpy, in shabby clothes |
| Three or more point releases behind | A cold (administrators are notified) |
| A new major version alone (5.3 while the site runs the newest 5.2.x) | Nothing: the site has every fix for its branch |
| Plugin updates available | Fleas |
| Data directory disk nearly full, or a huge standard log | Sluggish and overweight |
| Performance check warnings | Tired and yawning |
| Nothing wrong | Happy, with a party hat |

The pet shows the worst condition; the others appear as small indicators. Each input can
be switched off in the settings.

### Ignoring checks

Under *Active checks* the settings list every check in the security, status and performance
reports, one collapsible section per report ("Security checks: 20 of 23 active"). A ticked check is
active. Untick a check and the pet ignores it, whatever it reports; the block drops it at once, without waiting for the next
check-up. Three security checks warn on every normal site and can never be fixed, so they are
off (unticked) by default:

- **Administrators**: a list of the site's admins.
- **Backup of user data**: warns whenever any role besides admin may back up user data (managers
  can, by default).
- **XSS trusted users**: warns whenever any user may post unfiltered content (every editing teacher).

Tick them to have the pet count them again.

## Personality and stories

The pet remembers what happens and talks about it in a speech bubble under its status. Each line
comes from something real on the site:

| Story | What the pet does |
|---|---|
| Cron was down for an hour or more | Holds a grudge for a day ("You forgot to feed me for 6 hours..."); after a week without another outage it forgives you |
| The same scheduled task fails for 3 days or more | Names it: "`\core\task\...`" has given me a tummy ache for 4 days in a row |
| Disk 75% full or more | Gets visibly rounder; a big clean-up (at least 1 GB or 2% of the disk) is weight lost: "I lost 12 GB! I feel so light!" |
| Plugin updates waiting | Fleas as before; after 30 days it nags ("These fleas have been with me for 34 days. Please?"); when all are installed it has a bath, with bubbles |
| Site traffic (people active in the last 24 hours, checked hourly) | A record day gets a party with confetti; under 30% of the usual traffic makes it sleepy: "Quiet in here... where is everyone?" |
| Viewing between midnight and 5 a.m. (the viewer's own time zone) | Wears a nightcap: "Go to bed. I'll watch the site." Mornings get a greeting |
| Fixing a problem, or a problem coming back | "Thank you for fixing ...! That took 2 days." / "... again? Last time was in March; you fixed it in 2 days." |
| Milestones | 7, 30, 100 and 365 healthy days in a row; its 100th day; its birthday every year, with a cake |
| Calendar | A woolly hat in winter, sunglasses on summer days (setting *Hemisphere*: northern, southern or no seasons); New Year's Day |

**Traits.** Over time the pet grows a personality, shown in the block and in its small talk:
*anxious* (5 or more unwell days in the last 14: it shivers now and then unless it is happy or excited,
and sweats when anything is wrong),
*confident* (a 14-day healthy streak: it swaggers), *eager* (core updates installed within a week of
release at least as often as not) or *easy-going*. Traits change only the pet's manner, never the
health rules.

**Weekly diary.** Every Monday morning site administrators get the pet's diary as a notification:
healthy days, the week's events, what is still wrong, and a sign-off in character. Switch it off with
the *Weekly diary* setting, or per person in the notification preferences.

**Plain-words explanations.** Each problem in the list says, in one line, why it matters (for
example "Without secure cookies, the login cookie can travel over plain HTTP, where someone on the
network could copy it. Use HTTPS."). Checks from other plugins get a general line pointing to the
report.

## How it works

- A scheduled task runs on every cron run. Each run is one **feed**. Every few minutes
  (setting *Check-up interval*) it also runs the full **check-up** (Moodle's Check API
  security, status and performance checks plus a few direct checks) and stores the result
  in the plugin config, so rendering the block costs no extra queries.
- Cron and debugging are re-checked on every render, because a stopped cron also stops the
  task.
- A day is healthy when it had at least one check-up and nothing worse than a minor problem.
  Runs of healthy days grow the pet through four stages (hatchling, youngster, grown-up,
  elder); runs of unwell days shrink it back. It never dies.
- When the pet becomes ill (a serious or critical problem), site administrators get a
  notification, "Your Moodle is feeling poorly", at most once per throttle period.

## New Moodle releases

Since 0.2.0 the pet watches the moodle/moodle repository on GitHub for new releases on the
site's own branch: a site on 5.3 hears only about 5.3.x, and betas and release candidates
are ignored. When one appears, every site administrator gets a notification ("Hey! Moodle
5.3.3 is out!", message provider `newrelease`, so each admin chooses how it arrives), and the
block announces it above the pet until a newer release replaces it or the site runs that
version or a later one. The watched repository is fixed; it cannot be changed.

- The first check after installing, and the first check after the site moves to another
  branch, remembers the releases that already exist. Since 0.2.2 it announces the newest of
  them if it is newer than the site (a 5.3.1 site hears about 5.3.2 at once); older ones are
  never announced, so administrators are not flooded with old releases.
- While a newer release waits and the pet is otherwise well, it dances: "Byte is ready to get
  ahead of the game: Moodle 5.3.2 is out!" instead of "Byte is happy."
- Since 0.2.2 the settings page shows the outcome of the last check under *New Moodle
  releases* ("Last check …: OK. The newest Moodle 5.3 release on GitHub is 5.3.2; this site
  runs 5.3.1.", or the error), so an administrator can see the watch is working.
- Setting *Check for new Moodle releases* (*Site administration > Plugins > Blocks > Site
  pet*): Never, or every 15 minutes up to once a day; once an hour by default. Choose Never
  on a server that cannot reach GitHub.
- **Rate limit.** GitHub allows 60 unauthenticated requests an hour per server address, shared
  with any other software on it. Each check is exactly one request, because GitHub's
  "matching refs" endpoint returns every tag of the branch (`v5.3.`) in one unpaginated
  response. The scheduled task `watch_releases` runs every 5 minutes, but asks GitHub only when
  a check is due, and it logs every request before sending it and makes none while 30 have been
  made in the past hour, whatever the task's schedule is set to in *Scheduled tasks*. When
  GitHub answers 403 or 429, or says the address has no requests left, the pet waits until
  GitHub's reset time (at most a day).
- When GitHub cannot be reached, the repository is not found or the answer is not understood,
  the task logs it and tries again at the next check; errors never produce a notification.
  After 3 failed checks in a row the block says so ("Byte can't check GitHub for new Moodle
  releases: the last 3 checks failed.") with a link to the setting, where the checks can be
  set to Never. A rate limit is not counted as a failure; a successful check clears it.
- This feature is separate from the existing pet moods about being behind (the dancing
  "Update time!" pet comes from Moodle's own update checker), so both can show at once.

## Placement and access

Add the block to the Dashboard or to the site home. Only users with `block/sitepet:view` in
the system context (managers, and administrators) see it; for everyone else it is hidden.

On Moodle 5.3, new sites have the site home switched off (*Site administration > Appearance >
Navigation > Enable Home*), and logged-in users are sent to the Dashboard instead, so the
Dashboard is usually the place for the pet.

## Skins

The pet is drawn by the Mustache template `block_sitepet/skins/default`, which receives one
flag per feature (eyes, mouth, body shape, extras, growth). A theme can override it, and a
further skin can be added as `templates/skins/<name>.mustache` and selected with the
`block_sitepet/skin` config value.

## Accessibility

Every pet picture has a text alternative describing the condition, the status is also given
as text, and animations only play when the user has not asked for reduced motion.

## Privacy

The plugin stores site-level state only, no personal data. To hear about new Moodle releases
it calls api.github.com, sending only the public repository name moodle/moodle and the site's
branch (as the tag prefix, such as `v5.3.`), with the fixed user agent "Moodle block_sitepet"
(no site address), and stores only the releases seen and the times of its own requests. The
privacy provider declares this call as an external location, so it is listed in Moodle's plugin
privacy registry.

## Licence

GNU GPL v3 or later.
