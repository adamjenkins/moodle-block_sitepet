# Changelog

## [0.2.4] - 2026-12-24

### Changed

- The privacy provider declares GitHub (api.github.com) as an external location, listing what the release watch
  sends: the repository name moodle/moodle, the site's Moodle branch and the fixed user agent "Moodle
  block_sitepet". No personal data or site address is sent; the plugin still stores no personal data.
- The release-watch task's log lines come from language strings (`releasewatchlog_*`) and can be translated. The
  English wording is unchanged.
- `.gitattributes` keeps development files (`.github` and the like) out of ZIPs made with `git archive`.

### Fixed

- A pet with the anxious trait trembled without stopping, in every mood, which looked like a display glitch. It
  now shivers for about half a second, rests and bobs once, in a 4-second cycle (`block_sitepet-shiver` in
  `styles.css`), and only while it is neither happy nor excited. Reduced motion still switches it off.

## [0.2.3] - 2026-12-07

### Fixed

- A newer release already on the seen list (filed by a 0.2.0 or 0.2.1 check) was never announced, though the
  settings page named it. The block now compares the newest release known from GitHub with the running
  version, at every render, and notifies administrators once per version.

## [0.2.2] - 2026-12-07

### Added

- The settings page shows the outcome of the last GitHub release check: OK with the newest
  release on the branch, or what went wrong.
- After 3 failed checks in a row the block says the pet can't check GitHub for new releases, with
  a link to *Check for new Moodle releases* (where Never turns the checks off). Rate limits do not
  count; a successful check clears it.
- A well pet with a newer release waiting dances: "Byte is ready to get ahead of the game: Moodle
  5.3.2 is out!"

### Fixed

- The first check (after installing, or on a new branch) announced nothing, so a site already
  behind on its branch (5.3.1 with 5.3.2 tagged) was never told. It now announces the newest
  release when it is newer than the site.

## [0.2.1] - 2026-12-06

### Added

- `composer.json` for Packagist (`adamjenkins/moodle-block_sitepet`). No change to the plugin's behaviour.

### Fixed

- README said the plugin uses no external services; since 0.2.0 it asks api.github.com about new releases.

## [0.2.0] - 2026-12-06

### Added

- Watches moodle/moodle on GitHub for new releases on the site's own branch (a 5.3 site hears only
  about 5.3.x; betas and release candidates are ignored). Site administrators are notified (message
  provider `newrelease`) and the block announces the release ("Hey! Moodle 5.3.3 is out! You might
  want to upgrade.") until a newer one replaces it or the site runs it. The first check only
  remembers the releases that already exist, so nothing old is announced.
- Setting *Check for new Moodle releases* (Never, or 15 minutes to a day; hourly by default) and
  scheduled task `watch_releases`.
- At most 30 GitHub requests an hour, enforced by the task whatever its schedule; one request per
  check. Rate limits (403/429), unreachable GitHub and unexpected answers are logged and retried at
  the next check, never announced.

### Changed

- The privacy description names api.github.com and what is sent to it.

## [0.1.0] - 2026-12-06

### Added


- A site-health pet block for administrators, driven by the Check API (security, status,
  performance) plus direct checks for cron, debugging, upgrades, plugin updates, disk space and
  log size; growth stages from healthy streaks; throttled "feeling poorly" notifications to
  administrators.
- Personality and stories: the pet remembers cron outages (and forgives), names tasks that keep
  failing, gets rounder as the disk fills, nags about old plugin updates and has a bath when they
  are done, notices record and quiet days, sends late-night admins to bed, thanks you for fixes and
  remembers problems that come back, celebrates streaks, its 100th day and birthdays, and dresses for
  the season (setting *Hemisphere*). It talks in a speech bubble and grows a trait (anxious,
  confident, eager or easy-going).
- Weekly diary to site administrators every Monday (setting *Weekly diary*, message provider
  `diary`, scheduled task `send_diary`).
- Each problem in the list has a one-line plain-words explanation.
- Any check in the security, status and performance reports can be switched off: the *Active
  checks* settings list each report's checks in a collapsible section, ticked when active.
  Administrators, Backup of user data and XSS trusted users are off by default, since they warn on
  every normal site.
- Newer Moodle releases count only on the site's own branch, by how far behind the site is: one
  point release behind makes the pet excited for a week (it dances: "Update time!"), then sad (with a
  tear) if the site has not updated; two make it grumpy, three or
  more give it a cold. A new major version (5.3 on the latest 5.2) does not count.
- Requires Moodle 5.2 or 5.3.
