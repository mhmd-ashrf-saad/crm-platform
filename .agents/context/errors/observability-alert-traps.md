<!-- Context: errors/observability-alert-traps.md | Priority: high | Version: 1.1 | Updated: 2026-11-30 -->

# Two ways error tracking becomes noise

Both were observed on 2026-11-30, the day error tracking went live.

## 1. A health probe reported as an error event

**Symptom.** Sentry emails `RuntimeException: The database did not answer a
query` — the health endpoint's own failure, arriving as an application error.
Issues `SIJILNA-CRM-2` came from a deliberate negative test and looked exactly
like a real outage would.

**Cause.** `/up` fails by throwing, so the framework reports the exception and
the SDK captures it. Uptime Kuma polls that endpoint every 60 seconds with
`maxretries = 0`, so a sustained outage produces **up to 1,440 events a day**,
each one a duplicate of the Telegram alert already sent. Error tracking is for
defects to fix; an unreachable dependency is an ops signal with its own channel.

**Fix.** Throw a dedicated exception type and register it as non-reportable —
`$exceptions->dontReport(UnhealthyDependency::class)` in `bootstrap/app.php`.
`Handler::report()` returns at `shouldntReport()` *before* the reportable
callbacks the Sentry integration registers, so the event never leaves. The
endpoint still returns a failing status.

**Check.** With a recording Sentry transport installed, a failing `/up` must
produce **zero** envelopes while an ordinary thrown exception in the same setup
produces exactly one. A test asserting the class merely appears in a list is not
evidence; `tests/Feature/Health/HealthReportingTest.php` is the model.

## 2. Cron-monitoring a command that fails by design

**Symptom.** A Sentry cron monitor would report a failed check-in every five
minutes — **288 a day** — for a job that is known to be broken.

**Cause.** `inbound-emails:process` was scheduled every five minutes and always
exited 1 here: `MAIL_RECEIVER_DRIVER=sendgrid`, and
`SendgridEmailProcessor::processMessagesFromAllFolders()` throws deliberately,
because SendGrid Inbound Parse is a webhook with no IMAP mailbox to poll. That
mismatch was tracked as `crm-lob`, and putting `->sentryMonitor()` on it would
have converted a known defect into an alert storm that buries real failures.

**Fix.** Monitor only commands that can succeed (`campaign:process`, daily).
`crm-lob` removed the cause instead of the monitor: the command asks whether the
resolved processor can poll (`PollsMailbox`) and exits 0 with one INFO line when
it cannot, so `routes/console.php` monitors `inbound-emails:process` as well. The
trap still applies to any job that keeps failing by design.

## The general rule

Before instrumenting anything, ask how often it can fire and whether the
condition is a defect or a known state. A monitor on a failing-by-design job, or
an error event for an unreachable dependency, both scale by the poll interval and
drown the signal they were meant to carry.

## Related

- What the health endpoint checks → [../operations/deployment-homelab.md](../operations/deployment-homelab.md)
- Monitors and alerting targets → [../operations/deployment-homelab.md](../operations/deployment-homelab.md)
