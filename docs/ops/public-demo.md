# The public demo instance — provisioning it safely, resetting it, proving it

> **Status:** operator runbook for bead `crm-6qf`. The code half is shipped
> (`sijilna:demo-reset`, the demo guards, the scheduled reset); standing the
> instance up on a public hostname is an operator step and is listed as such
> in §7 — nothing here claims a public demo is already reachable.
> **Share with a client?** No — §5 names the credentials file that holds every
> demo password in clear text.
> **Companions:** [demo-dataset.md](demo-dataset.md) (what the seeder writes,
> wipes and spares, and the §5 counts this runbook verifies against),
> [`deploy/README.md`](../../deploy/README.md) (provisioning, the scheduler
> units, the tunnel ingress), [incident-response.md](incident-response.md).

## 1. What a public demo must guarantee

Four properties, each verifiable:

1. **Seeded data only, no real data.** The instance is built from
   `Database\Seeders\Demo\DemoSeeder` fixture data. The only non-demo row the
   reset preserves is the operator's own login (§4).
2. **It cannot send outbound mail.** Structurally, not by policy: the
   configured mailer is `log`, which writes to the log channel and opens no
   network connection. The reset command re-proves this on every run and
   refuses to run under any sending mailer.
3. **It resets itself.** `sijilna:demo-reset` runs daily from the Laravel
   scheduler (`SIJILNA_DEMO_RESET_AT`, default `03:00` in `APP_TIMEZONE`),
   wiping whatever a visitor typed and rebuilding the fixture dataset.
4. **A reset returns it to the documented state.** The command verifies the
   §5 counts of `demo-dataset.md` (8 organizations, 19 persons, 12 products,
   27 leads, 10 quotes, 3 demo users) after every run and fails loudly
   otherwise.

## 2. The demo guards (both, always)

`sijilna:demo-reset` refuses — exits non-zero, wipes nothing — unless:

- `SIJILNA_DEMO_INSTANCE=true` (`config/sijilna.php`), so it can never wipe a
  client installation; and
- the default mailer resolves to transport `log` or `array`
  (`config/sijilna.php` → `demo_mailers`). The guard reads the transport, not
  the mailer name, so a custom mailer backed by SMTP still fails, and the
  stock `failover` mailer (smtp first) fails too.

The scheduled entry in `routes/console.php` carries the same demo check as a
`when()` filter, so a non-demo instance never fires it. Both layers are kept
deliberately: removing the flag stops the schedule, and hand-running the
command still refuses.

Check the guards without resetting anything:

```bash
php artisan sijilna:demo-reset --dry-run
# Demo guards pass: demo instance declared, mailer [log] (transport [log])
# cannot deliver outbound mail. No reset was run.
```

## 3. Provision the instance, then apply the demo delta

1. Provision a second instance exactly as `deploy/README.md` describes
   (`deploy/provision-instance.sh`): its own compose project, containers,
   volume and loopback port, seeded with the demo dataset (`demo-dataset.md`
   §1). A demo never shares the live instance's database or volume.
2. Apply `deploy/.env.demo.example` on top of that instance's `.env` — it is
   a delta over `deploy/.env.deploy.example`, not a standalone template:
   `SIJILNA_DEMO_INSTANCE=true`, `SIJILNA_DEMO_RESET_AT`, `MAIL_MAILER=log`,
   empty SMTP and IMAP credentials.
3. Recreate the app container so the new environment is read (an `.env` edit
   does not reach a running container — see `deploy/README.md`), then run
   the verification in §6 before calling anything public.
4. Install the scheduler tick for this instance (the systemd timer or the
   cron line in `deploy/README.md` §"The scheduler must be called every
   minute") and confirm with `schedule:list` that `sijilna:demo-reset` is
   listed at the configured time. One tick per minute per instance; never
   two mechanisms on one instance.

> **Expected noise:** on a production demo with `MAIL_MAILER=log`,
> `MailDeliveryServiceProvider` logs one critical line at boot saying the
> mailer sends nothing. On the demo that line is the proof, not a fault.
> Password-reset mail, workflow mail and notifications go to the log on this
> instance by design — a visitor who asks for a password reset gets nothing
> delivered. That is the point; the shared prospect login is §5.

## 4. "No real data" — what survives a reset, inspected

`DemoSeeder` (and therefore the reset) preserves exactly one kind of row
outside the fixture dataset: users whose email is **not** on the reserved
`@sijilna.demo` domain — in practice the operator's own admin login, asserted
byte-identical after every run (`demo-dataset.md` §2). Everything else a
visitor creates — leads, contacts, companies, quotes, activities, web-form
submissions, tags, campaigns — is wiped wholesale.

Verify what is actually stored, rather than trusting that paragraph. On the
demo database:

```sql
-- Users: only the operator login(s) may sit outside the demo domain.
SELECT email FROM users WHERE email NOT LIKE '%@sijilna.demo';

-- Every contact address in the fixture dataset is on a reserved domain
-- (`persons.emails` is a JSON column; 0 is the clean answer).
SELECT COUNT(*) FROM persons
 WHERE emails IS NOT NULL AND emails NOT LIKE '%@example.com%';
```

The first query returning exactly the operator login(s) you created — and
nothing else — is the "contains no real data" evidence. Anything else there
is a real account on a public instance: remove it or rethink why it exists.

## 5. The prospect login, and the daily password rotation

A reset regenerates the three demo passwords and rewrites the database-bound
credentials file (`demo-dataset.md` §4). There is no fixed public password and
there must not be one committed anywhere.

So the working arrangement is: the operator reads the current `manager`
password from that file and shares it with the prospect for the day. It stops
working at the next daily reset — by design, since a published permanent
credential on a public instance is a standing invitation. `DemoSeederTest`
pins that the file authenticates against the rows after consecutive runs.

## 6. Verification procedure (run once at provisioning)

```bash
# Guards, mailer included, without resetting:
php artisan sijilna:demo-reset --dry-run

# The mailer the running container actually resolved (recreated in §3):
docker compose -f deploy/docker-compose.yml exec app \
  php artisan tinker --execute='echo config("mail.default"), " / ", config("mail.mailers.".config("mail.default").".transport"), PHP_EOL;'

# Scheduler sees the reset:
php artisan schedule:list | grep demo-reset

# Mutate, reset, and watch it return to the documented state:
php artisan sijilna:demo-reset
```

Then run the §4 queries and confirm the counts the command printed. A reset
that reports success but leaves your mutation in place has failed its only
job — the command's own post-seed count check exists to catch exactly that.

## 7. Operator-owned remainder (not done by any code here)

These need the operator and are the reason `crm-6qf` stays open after the
code lands:

1. **A second instance actually stood up** — `provision-instance.sh` run for
   the demo, with its own hostname, volumes and port.
2. **DNS and tunnel ingress** for the demo hostname (the `homelab-demos`
   tunnel rule), so the instance is publicly reachable over HTTPS.
3. **The §6 verification run against that public instance**, including
   loading it from outside the tailnet/host network.
4. **Sharing the day's manager password** with a prospect (§5) — a human step
   by design.

## Sources

- **Code:** `app/Console/Commands/DemoResetCommand.php`, `config/sijilna.php`,
  `routes/console.php` (the scheduled entry), `database/seeders/Demo/`,
  `app/Providers/MailDeliveryServiceProvider.php` (the expected critical line).
- **Template delta:** `deploy/.env.demo.example`.
- **Tests:** `tests/Feature/Demo/DemoResetCommandTest.php`.
- **Dataset contract:** [demo-dataset.md](demo-dataset.md) §2 (what survives),
  §4 (credentials), §5 (the counts).
- **Provisioning and scheduler:** `deploy/README.md`,
  `deploy/provision-instance.sh`, `scripts/systemd/sijilna-schedule.*`.
