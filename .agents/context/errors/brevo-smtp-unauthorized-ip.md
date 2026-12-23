<!-- Context: errors/brevo-smtp-unauthorized-ip.md | Priority: high | Version: 1.0 | Updated: 2026-12-04 -->

# Brevo SMTP key rejects the sending host's IP

## Symptom

`storage/logs/laravel.log` carries, once a night at 00:00:

```text
production.ERROR: Failed to authenticate on SMTP server with username
"…@smtp-brevo.com" using the following authenticators: "CRAM-MD5", "LOGIN",
"PLAIN". Authenticator "CRAM-MD5" returned … with message
"525 5.7.1 Unauthorized IP address"." …
```

All three authenticators report the same 525. With synchronous mail the failure
is an `ERROR` log line and the scheduled `campaign:process` run exits 1; older
queued builds filled `failed_jobs` with `Webkul\Marketing\Mail\CampaignMail`
rows, one per recipient per night (rows still there are historical).

## Cause

Not a stale password. The Brevo SMTP key carries an **authorized-IP
restriction**, and the relay refuses the sending host's egress IP. Brevo answers
`525 5.7.1 Unauthorized IP address` — a different code from the `535` a genuinely
wrong credential gets.

`packages/Webkul/Marketing/src/Providers/MarketingServiceProvider.php` schedules
`campaign:process` `->daily()`, i.e. 00:00 in `APP_TIMEZONE`. That command fires
every `marketing_campaigns` row with `status = 1` and sends one `CampaignMail`
per person address synchronously with `Mail::send()`, so the refusal fails the
command and logs at `ERROR` rather than filling `failed_jobs`. A queued build
used to enqueue each mail and leave the failure in the job table, where nothing
looked broken until someone opened `failed_jobs`.

`Campaign` mails every `persons.emails` value and never reads
`marketing_campaigns.mail_to`, so the demo's `@example.com` contacts bound the
damage. In the older queued build the backlog was the problem: hundreds of rows
a night hid a real queue failure behind noise.

## Check

Two things, in this order.

**Read the exception for the code.** `525` in the transport message is this
failure; `535` is a credential failure; `530` is an account-level block. The
outer message is identical in all three, because Symfony logs the authenticator
chain and not the decisive line.

**Probe the relay raw from the affected host**, which surfaces the server's own
words:

```bash
python3 - <<'PY'
import smtplib
s = smtplib.SMTP('smtp-relay.brevo.com', 587, timeout=15)
s.ehlo(); s.starttls(); s.ehlo()
try:
    s.login('<smtp-login>', '<smtp-key>')
    print('authenticated')
except smtplib.SMTPAuthenticationError as e:
    print(e.smtp_code, e.smtp_error)
PY
```

`235 2.0.0 Authentication succeeded` means the path is open; `525` from this
probe is the allow-list and nothing on the server can change it.

Run it **from the host whose IP is refused** — a probe from a laptop on a
different network authenticates fine and proves nothing.

## Fix

Remove the authorized-IP restriction on that SMTP key in the Brevo dashboard:
**SMTP & API → SMTP keys**. Brevo exposes no API endpoint for the IP allow-list,
so no `artisan`, `.env` or container change can repair this; the dashboard is the
only lever, and it is not in this repository.

Then prove the transport with one real send (`Mail::raw` via `tinker`, or a
`campaign:process` run): the send should succeed and `campaign:process` should
exit 0, with no new `ERROR` line in `storage/logs/laravel-*.log`. `failed_jobs`
is no longer where this failure lands — any `CampaignMail` rows already in it are
historical.

## Note

Dropping the IP restriction makes the key usable from any address on the
internet. Treat it as a credential: a copy in a transcript, a log line or a
support ticket is a compromise, and it should be rotated once the immediate
send is proven.

## Related

- Queue worker, scheduler and the mail-failure contract → [../operations/deployment-homelab.md](../operations/deployment-homelab.md)
- Queue and mail configuration in the local checkout → [../operations/environment-and-deployment.md](../operations/environment-and-deployment.md)
