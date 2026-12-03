<!-- Context: operations/app-timezone.md | Priority: high | Version: 1.0 | Updated: 2026-12-03 -->

# Application Timezone

`APP_TIMEZONE` is one value with four declarations that must agree:
`.env.example`, both CI workflows, `deploy/.env.deploy.example` and
`config/app.php`'s default. All four read `Africa/Cairo`;
`tests/Feature/TimezoneConsistencyTest.php` holds the two templates and the
config default to that value and both admin layouts to the meta — the workflows
are not testable from the suite and pin the key in their own `sed` line.

## Key points

- **CI has no zone of its own.** Both workflows copy `.env.example` and then pin
  `APP_TIMEZONE` beside their other pins, so the zone is a decision in the
  workflow instead of something inherited from a template.
- **The admin layouts publish `<meta name="app-timezone">`** built from
  `config('app.timezone')` — in the core layout **and** in the `Sijilna/Brand`
  override, because that override replaces the file wholesale and a core-only
  meta never renders.
- **A test that asserts "today" derives it from that meta**, never from the
  runner's clock. A UTC runner and a `Africa/Cairo` app disagree for the last two
  hours of the UTC day (three in summer — Egypt observes DST), so a
  runner-derived expectation passes all day and fails at night, which is the
  worst shape a red build can have.
- **A live instance is not migrated by a template change.** Naive datetimes are
  re-read in the new zone: the digits stay, their meaning moves. Changing it on
  an instance holding data is its own window, followed by recreating `app` and
  `worker` and re-reading `php artisan schedule:list`.
- **Every scheduled job moves with it**, so a cron cadence that reads as wrong
  may be the zone rather than the schedule. Compare the job's firing time
  against `php artisan schedule:list` before editing a command.

## Related

- Locale, currency and the deploy template's defaults → [provisioning.md](provisioning.md)
- The homelab instance still reads `Asia/Kolkata` (`crm-5pc`) → [deployment-homelab.md](deployment-homelab.md)
- The layout edit and why it is not branding → [../guides/rebrand-boundary.md](../guides/rebrand-boundary.md)
