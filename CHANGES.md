# Changes

## 0.2.4 (2026-12-24)

- An anxious pet no longer trembles without stopping. It shivers for a moment and then rests, and only while it is
  neither happy nor excited.
- Privacy: the plugin now declares GitHub (api.github.com) as an outside location in Moodle's
  privacy registry (Site administration > Users > Privacy and policies > Plugin privacy registry).
  It describes exactly what the release watch sends: the repository name moodle/moodle, the site's
  Moodle branch (such as 5.3) and the fixed user agent "Moodle block_sitepet". No personal data, no
  site address and no other site data is sent, and the plugin still stores no personal data.
- The release-watch scheduled task's log lines (for example "Release watch: no check due.") now
  come from the language pack, so they can be translated. The English wording is unchanged.

## 0.2.3 (2026-12-07)

- Fixed: a newer release was still not announced on a site whose earlier check (0.2.0 or 0.2.1)
  had already filed it as seen: the settings page said "The newest Moodle 5.3 release on GitHub
  is 5.3.2; this site runs 5.3.1" while the pet stayed happy. The block now announces the newest
  release of the site's branch known from GitHub whenever it is newer than the version the site
  runs, straight from the stored data (no new check needed), and the administrators are notified
  once per version at the next check.

## 0.2.2 (2026-12-07)

- Fixed: a site already behind on its branch heard nothing. The first check only remembered the
  releases on GitHub, so a 5.3.1 site with 5.3.2 already tagged never announced it. Now the first
  check announces the newest release if it is newer than the site (and notifies the
  administrators once); older releases are still never announced.
- New: while a newer release waits and the pet is otherwise well, it dances and says "Byte is
  ready to get ahead of the game: Moodle 5.3.2 is out!" instead of "Byte is happy."
- New: the settings page shows the outcome of the last GitHub check (OK with the newest release,
  or the error), so you can see the release watch is working.
- New: after 3 failed checks in a row (GitHub unreachable, an HTTP error or an answer it cannot
  read) the block says the pet can't check GitHub, with a link to the setting where the checks
  can be turned off. A rate limit does not count; a successful check clears the warning.

## 0.2.1 (2026-12-06)

- Adds `composer.json`, so the plugin can be installed from Packagist as
  `adamjenkins/moodle-block_sitepet`. No change to the plugin itself; everything in 0.2.0 below still applies.
- README: installation steps, and the requirements now name api.github.com, which 0.2.0 started using.

## 0.2.0 (2026-12-06)

- New: the pet watches moodle/moodle on GitHub for new releases on the site's own branch (a 5.3
  site hears only about 5.3.x; betas and release candidates are ignored). Every site administrator
  gets a notification (new message provider `newrelease`) and the block announces it: "Hey! Moodle
  5.3.3 is out! You might want to upgrade." The announcement stays until a newer release replaces it
  or the site is upgraded to it. The first check only remembers the releases that already exist.
- New setting *Check for new Moodle releases*: Never, or every 15 minutes to once a day (hourly by
  default). New scheduled task `watch_releases`.
- At most 30 requests an hour to api.github.com, whatever the scheduled task's timing (each check is
  one request). When GitHub rate-limits or cannot be reached, the pet logs it and tries again later.
- Only the public repository name moodle/moodle and the branch are sent to GitHub; the privacy
  description says so.
