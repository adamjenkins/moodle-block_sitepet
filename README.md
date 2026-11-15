# Site pet block (block_sitepet)

A virtual pet for site administrators that reflects the health of the Moodle site. It
gets hungry, ill or grumpy when housekeeping slips, and happy (with a little hat) when
everything is fine. Click the pet to see each problem, with a link to the admin page where
it can be fixed.

## What the pet notices

| Signal | Condition |
|---|---|
| Cron not run recently / runs too rarely | Hungry, then starving |
| Failed or stuck scheduled and ad-hoc tasks (Check API `tool_task_*`) | Tummy ache |
| Security check warnings and errors | A cold |
| Any critical security or status check | Bedridden |
| Developer debugging left on | Dizzy, with swirling stars |
| Pending upgrade, or a newer Moodle release available | Grumpy, in shabby clothes |
| Plugin updates available | Fleas |
| Data directory disk nearly full, or a huge standard log | Sluggish and overweight |
| Performance check warnings | Tired and yawning |
| Nothing wrong | Happy, with a party hat |

The pet shows the worst condition; the others appear as small indicators. Each input can
be switched off in the settings.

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

The plugin stores site-level state only, no personal data.

## Licence

GNU GPL v3 or later.
