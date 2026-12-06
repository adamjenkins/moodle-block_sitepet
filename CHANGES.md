# Changes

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
