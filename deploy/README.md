# Deploying Sijilna on the homelab

The production stack lives in this directory: `docker-compose.yml`, the
`.env.deploy.example` template, and `docker/` — `php.Dockerfile`, `php.ini`,
`php-fpm.conf`, `nginx.conf` and `entrypoint.sh`. It runs the same application
this checkout runs locally, as four containers instead of `php artisan serve`
plus a MySQL container.

| What | Value |
| ---- | ----- |
| Host path | `/opt/sijilna/app` on the homelab |
| Loopback port | `127.0.0.1:3102` (nginx) — **loopback only** |
| Public URL | `https://crm.mohamedlabs.com` |
| Tunnel | Cloudflare Tunnel `homelab-demos`, public hostname → `http://127.0.0.1:3102` |
| Database volume | named volume `sijilna-db-data` (not a bind mount) |
| Containers | `sijilna-web` (nginx), `sijilna-app` (PHP-FPM 8.3), `sijilna-db` (MySQL 8.4) |

Only `sijilna-web` publishes a port, and the mapping is `127.0.0.1:3102:80`.
Publishing it on `0.0.0.0` would put the CRM on the whole LAN — that is a hard
rule on this host, not a preference.

This directory is also the provisioning path for a **second** instance on the
same host (another client, a test copy, a staging stack). Every name a second
stack would collide on is one of the seven instance-identity keys in
`deploy/.env`, whose default is the value in the table above, so the live
deployment resolves exactly as it always has. See [Second instance](#second-instance).

The front-end assets are **not committed**: `public/build`,
`public/{admin,installer,webform,sijilna-ui}/build` are built in the image from
the pinned lockfiles (Node `assets` stage, `npm ci`), then refreshed by the app
container into the shared `sijilna-public` volume that `web` serves. So
`docker compose up -d --build` is the whole deploy.

## First deploy

```bash
sudo mkdir -p /opt/sijilna
sudo git clone git@github.com:mhmd-ashrf-saad/crm-platform.git /opt/sijilna/app
cd /opt/sijilna/app

# 1. One env file, two names: compose interpolates deploy/.env, and the app
#    container mounts ../.env read-only. A symlink keeps them byte-identical
#    forever; copying twice is how DB_USERNAME drifts and the app cannot log in.
cp deploy/.env.deploy.example .env
ln -s ../.env deploy/.env

# 2. APP_KEY. `php artisan key:generate --show` cannot be used here: artisan
#    needs vendor/, which is not committed and is only installed inside the
#    image. The key is 32 random bytes, base64-encoded, which is exactly what
#    Laravel's own generator produces for AES-256-CBC.
KEY=$(docker run --rm php:8.3-fpm-bookworm php -r 'echo "base64:".base64_encode(random_bytes(32));')
sed -i "s|^APP_KEY=.*|APP_KEY=${KEY}|" .env

# 3. Secrets. DB_PASSWORD, DB_ROOT_PASSWORD and the first-boot administrator
#    pair SIJILNA_ADMIN_EMAIL / SIJILNA_ADMIN_PASSWORD. Nothing is defaulted
#    anywhere in this stack; an empty APP_KEY stops the container on purpose.
$EDITOR .env
chmod 600 .env

# 4. Hand both mounted paths to the FPM user, uid/gid 33 (www-data).
#    storage/ is bind-mounted, so the image's ownership does not apply to it;
#    the entrypoint re-applies that one on every start, but doing it once here
#    avoids a first boot spent failing. .env has no such safety net -- see
#    "The .env mode has two cases" below, because skipping this line is what
#    makes the app container restart-loop on the very first boot. This is a NEW
#    instance: 640, owner the deploy user, group www-data (33).
sudo chown mohamed:www-data .env
sudo chmod 640 .env
sudo chown -R 33:33 storage bootstrap/cache

# 5. Build and start. The first build compiles six PHP extensions (several
#    minutes); later builds reuse those layers.
sudo docker compose -f deploy/docker-compose.yml up -d --build
```

On that first start the `app` container waits for MySQL, runs
`package:discover`, `migrate --force`, `sijilna:data-patches`, then — because
`storage/installed` does not exist yet — the unattended installer
(`sijilna:install --skip-env-check --skip-admin-creation --no-interaction`),
which runs `migrate:fresh`, runs the data patches again and seeds the install
locale, followed by `scripts/create-admin.php`. If the administrator pair was left empty
the container logs a warning and keeps running; create the account deliberately:

```bash
sudo docker compose -f deploy/docker-compose.yml exec app \
  env SIJILNA_ADMIN_EMAIL='admin@example.com' SIJILNA_ADMIN_PASSWORD='<chosen>' \
  php scripts/create-admin.php
```

After a successful first boot, delete `SIJILNA_ADMIN_EMAIL` and
`SIJILNA_ADMIN_PASSWORD` from `.env` and restart the app container: the
credentials have done their job and do not need to sit in a file the container
keeps reading.

The installer is fenced against data loss, and the fence is not a formality.
`sijilna:install` refuses to run `migrate:fresh` on a database that already
holds an installed application — administrator rows, or
`installation.completed` — unless `--discard-existing-data` is passed, and this
entrypoint never passes it. So a container started with no `storage/installed`
marker over a populated database **exits 1** instead of rebuilding the schema:
docker restarts it, it logs the same refusal, and it crash-loops. That is the
intended failure — the alternative is the wipe — and the recovery is never a
reinstall, it is recreating the marker (see "The installer refused to run"
below). A genuinely empty database is unaffected: nothing is installed, so
nothing is refused.

## Locale, currency and timezone

`deploy/.env.deploy.example` ships `APP_LOCALE=ar` and `APP_CURRENCY=EGP`, because
this is an Arabic-first product for the Egyptian market: the admin, the PDFs, the
emails and the sales kit are Arabic, and the demo dataset and offer sheets are
priced in EGP. `deploy/provision-instance.sh` copies that template and re-states
neither key, so a second instance inherits both.

Both are plain configuration, read where they are used and nowhere cached:
`config/app.php` reads them, `sijilna:install` re-reads them from `.env`
(`Installer.php:461-462`) and seeds the install locale from `config('app.locale')`,
and every money surface formats through `config('app.currency')` —
`Core::formatBasePrice()`, `Core::currencySymbol()`, the datagrid money columns and
`quotes/pdf.blade.php`. There is no `currencies` table and no hardcoded symbol or
currency id; amounts are stored as plain decimals.

Change either **before the first boot**:

```bash
sed -i 's/^APP_LOCALE=.*/APP_LOCALE=en/; s/^APP_CURRENCY=.*/APP_CURRENCY=SAR/' .env
```

`APP_LOCALE` is safe to change later — it only selects UI strings. **`APP_CURRENCY`
is not.** Stored amounts carry no currency of their own, so switching the base
currency on a running instance reinterprets every existing price, quote total and
product row without converting any of them: `45,000.00 EGP` starts reading
`45,000.00 SAR`. That is a data migration — rewriting the stored numbers at a
documented rate, with the old base recorded — not a config edit, and it is out of
scope here. A live instance keeps the currency it was installed with, and this
template change reaches only instances provisioned after it. (Editing
`deploy/.env.deploy.example` reaches no running instance at all — see the end of
"A `.env` edit does nothing until the app container is recreated".)

### Timezone

The same template ships `APP_TIMEZONE=Africa/Cairo`. It shipped
`Asia/Kolkata` until 2026-12-01, a leftover that put every day boundary two and a
half hours off the market the product sells in: Laravel evaluates each cron
expression in this zone, so `campaign:process` at `00:00` fired at 20:30 Egypt
time, and every server-rendered date was formatted in `+05:30` on an Egyptian
screen. `config/app.php` reads the key; `deploy/docker/php.ini` deliberately keeps
`date.timezone = UTC`, so the container clock and PHP's own default stay in UTC and
the application zone is the only thing that changes.

**This reaches new instances only**, and on an existing one it is not a
like-for-like edit. The schema stores naive datetimes, so they are reinterpreted
in whatever zone the instance names: every activity, quote, lead and audit
timestamp is re-read through the new offset — the digits stored stay put, their
meaning moves. On a fresh instance an hour or two of drift is invisible; on one
whose dates have been reported to a client it is a decision to take in its own
window, not a config tidy-up. When it is changed, recreate `app` **and** `worker`
so both read the new value, then confirm the schedule moved:

```bash
sudo docker compose -f deploy/docker-compose.yml exec -T app php artisan schedule:list
```

## The .env mode has two cases

Two cases, deliberately different, and each document below says which one it
describes (`docs/ops/decisions-to-confirm.md` D34, settled 2026-12-01 on
`crm-st3`). **A new instance is `640`, owned by the deploy user,
group `www-data` (33)** — what `deploy/provision-instance.sh`'s
`harden_env_file()` writes and then re-asserts with `stat`. **The existing live
instance keeps `600` owned by uid `33` as the accepted exception**: it reads the
file through ownership instead of the group, it has booted that way, and nobody
gains anything by churning a live secret file during an incident. The price of
the exception is the one-time host-side step in this section, which a deploy
needs anyway. Never `644`, and never convert one case into the other to make
the documents look tidy.

`.env` is mounted read-only at `/var/www/html/.env` and every artisan command in
the entrypoint runs as `www-data`, so **uid/gid 33 must be able to read it**. It
also has to be readable by **`mohamed`**, because `deploy.sh` runs as that user
and `docker compose` interpolates `deploy/.env` (a symlink to this file) before it
talks to the daemon — with `33:33 0600` every deploy dies with
`open /opt/sijilna/app/deploy/.env: permission denied`. Owner `mohamed`, group
`www-data`, mode `0640` satisfies both and still keeps the file off the world.
That failure is the whole cost of the live instance's `600` uid-33 exception, and
the host-side step below is its fix.

The first real deploy proved what happens when the container's user cannot read
it: the container restart-looped with

```text
file(/var/www/html/.env): Failed to open stream: Permission denied
```

thrown from the installer's `getEnvAtRuntime()`, which does
`file(base_path('.env'))` (`packages/Webkul/Installer/src/Console/Commands/Installer.php`).
A `chmod 600 .env` owned by the human who edited it fails exactly this way. `600`
owned by uid `33` does not — the container reads that one through ownership, which
is why it is accepted on the live instance.

What makes the symptom confusing is that **Laravel itself still booted**: the
compose `env_file` injects the same keys into the container environment, so the
app connected to MySQL and the rest of the boot progressed while only the
installer — the one component that reads the file directly — died. "The database
is fine but the container is in a restart loop" is this bug.

```bash
sudo chown mohamed:www-data /opt/sijilna/app/.env
sudo chmod 640 /opt/sijilna/app/.env
```

Do not widen the mode to `644` to "fix" it: the file holds `APP_KEY`, the
database passwords and the first-boot administrator pair. Owner-plus-group at
mode `640` is the intended state, and group `www-data` is what the container's
worker reads it through. The entrypoint
**cannot** correct this itself — the mount is read-only and the ownership lives
on the host inode — so it is a one-time host step that then survives every
restart, rebuild and `up -d`. If it is ever reset to `www-data:www-data`, the
container still boots and the *deploy* stops working, which is a more confusing
symptom than the restart loop; `ls -l /opt/sijilna/app/.env` should show
`mohamed www-data`.

## The scheduler must be called every minute

Campaign sending, inbound email fetching and automation all hang off Laravel's
scheduler. The stack never calls it: no cron entry ships with it, no container
runs `schedule:run`, and `app` itself starts no scheduler. **A deployed instance
without a per-minute tick looks healthy and does nothing on
schedule** — the queue is not involved, so no job fails and no error is logged;
the campaigns simply never send and the mailbox never refreshes.

The queue worker does not cover this either: a healthy `worker` with a
`database` queue does not run `schedule:run`, so scheduled work still needs the
scheduler tick.

What the app registers today (`php artisan schedule:list`):

| Job | Cadence | What silently stops |
| --- | ------- | ------------------- |
| `inbound-emails:process` | every five minutes | new mail never reaches the activity/mailbox views |
| `campaign:process` | daily at 00:00 | scheduled campaigns never send |

### The systemd timer (the mechanism)

`scripts/systemd/sijilna-schedule.service` and `scripts/systemd/sijilna-schedule.timer`
are that tick. They are templates: `@CHECKOUT@` is substituted at install time,
and it is `/opt/sijilna/app` on the live instance. Install and enable:

```bash
cd /opt/sijilna/app
for unit in sijilna-schedule.service sijilna-schedule.timer; do
  sed "s|@CHECKOUT@|$PWD|g" "scripts/systemd/$unit" \
    | sudo tee "/etc/systemd/system/$unit" >/dev/null
done
sudo systemctl daemon-reload
sudo systemctl enable --now sijilna-schedule.timer
```

It is a **system** unit, not a user unit like `crm-platform-backup`: it sets
`User=mohamed` so the tick reaches the docker socket with no `sudo`, and only a
system unit honours `User=`. The timer uses `OnBootSec` + `OnUnitActiveSec=1min`
rather than a calendar line, because the interval is measured from the last
*activation*: a slow tick delays the next one instead of stacking a second
`schedule:run` on top of it, and systemd will not start a unit that is still
running. One tick per minute is correct — it is the scheduler's own clock and it
dispatches only what is due.

The command shape is the one already proven on the live host: `docker compose
exec -T app` with `/usr/bin/setpriv` down to `www-data`, so the tick runs as the
same `uid=33 gid=33` PHP-FPM does. Run it once by hand and, when nothing is due,
it prints `INFO  No scheduled commands are ready to run.` and exits 0 — a healthy
tick, not a failure.

### The cron line (an alternative, never both)

A host without systemd fits the same tick in one cron entry, and this is the line
that was measured firing on the development instance:

```cron
* * * * * cd /opt/sijilna/app && docker compose -f deploy/docker-compose.yml exec -T app \
  setpriv --reuid=www-data --regid=www-data --clear-groups php artisan schedule:run \
  >> /opt/sijilna/schedule.log 2>&1
```

Its log is `/opt/sijilna/schedule.log`, not `/var/log`: cron runs as `mohamed`,
who cannot write `/var/log`, so the redirect — not the scheduler — is what would
fail, silently, to local mail. No `sudo` in it either: cron cannot answer a
password prompt, and `mohamed` already reaches the daemon the way `deploy.sh`
does. Run one mechanism or the other, never both: two ticks of one scheduler fire
the same due jobs twice.

Check it is running:

```bash
systemctl list-timers sijilna-schedule.timer   # NEXT within a minute, LAST advancing
journalctl -u sijilna-schedule.service -n 20   # a tick a minute, no stack traces
sudo docker compose -f deploy/docker-compose.yml exec -T app \
  setpriv --reuid=www-data --regid=www-data --clear-groups \
  php artisan schedule:list                    # what SHOULD fire, and when
date -u                                        # compare with the journal's clock:
                                               # a LAST that stops advancing is a dead scheduler
```

A tick that runs but whose job fails still proves the scheduler works — read the
job's own output in `storage/logs/laravel.log` and in the journal. A timer with no
installed service unit is silent, so `list-timers` printing nothing is the
failure to look for.

### Prove inbound mail after go-live (operator)

A ticking timer only proves `schedule:run` fires; inbound mail is live only when
a message arrives and links itself. On a **test mailbox first — never the
client's live inbox**:

1. In the instance `.env`, set `MAIL_RECEIVER_DRIVER=webklex-imap` and the
   `IMAP_HOST` / `IMAP_PORT` / `IMAP_ENCRYPTION` / `IMAP_USERNAME` /
   `IMAP_PASSWORD` values. The password exists only here: the settings screen
   (`التهيئة ← إعدادات البريد الإلكتروني ← حساب IMAP`) accepts host, port,
   encryption, certificate validation and username, and has no password field.
   Leave `IMAP_FOLDERS` unset so the poll reads INBOX only, and
   `IMAP_WINDOW_DAYS` unset for the 10-day default, unless this instance
   deliberately widens either.
2. Recreate the app container and confirm the timer above is ticking.
3. Send two probes to the monitored address: a reply inside an existing thread
   that is already linked to a lead or contact, and one fresh message.
4. After the next poll tick (within five minutes; the job is registered
   `withoutOverlapping()`, so a slow poll never stacks a second one), read the
   newest stored rows:

   ```sql
   SELECT message_id, lead_id, person_id, parent_id FROM emails ORDER BY id DESC LIMIT 5;
   ```

   The reply inherits the thread root's `lead_id`/`person_id` and its
   `parent_id` points at the root; the fresh message links the sender's
   `person_id` when the sender is a known contact, and stays unlinked while
   `INBOUND_CREATE_LEAD_FOR_UNKNOWN_SENDERS` is off (the default — enabling it
   is an operator decision, since every unknown sender then becomes a lead).
   Both probes must link with **zero manual linking**; a row that appears only
   after someone links it by hand has not proved the poll.

Record the provider host, username and mailbox address in the handover ticket —
names only, never the password value
([secrets-handling.md](../docs/ops/secrets-handling.md) §3f).

### The queue worker

`deploy/docker-compose.yml` declares a fourth service, `worker`, running the same
image as `app` with no HTTP surface, no published port and `--memory=192`:

```yaml
entrypoint: ['php']
command: ['artisan', 'queue:work', 'database', '--queue=default', '--sleep=3',
          '--tries=1', '--timeout=60', '--memory=192', '--max-time=3600']
user: '33:33'
```

Both the entrypoint and the command are overridden, and that is not tidiness.
The image's ENTRYPOINT is `deploy/docker/entrypoint.sh`: it chowns `storage/`,
runs `package:discover`, runs `migrate --force` and `sijilna:data-patches`, and
on a box with no `storage/installed` marker runs the installer — whose first
step is `migrate:fresh`, then data patches and seeders. A worker replica inheriting that entrypoint would race `app`
through all of it on every start, so the worker starts `php` directly.

`--tries=1` is deliberate: the queued work here is data-transfer imports,
Google Contact exports and WhatsApp replies, and a retry re-runs a batch or
re-sends a reply instead of recovering it. `--timeout=60` sits under
`config/queue.php`'s `retry_after` of 90 s, so the queue can never hand a job
that is still running to a second worker; `--memory=192` sits under `php.ini`'s
256M, so the worker stops itself rather than the kernel. `stop_grace_period` is
70 s, past the job timeout, because Docker's 10 s default would SIGKILL a job
mid-send. The healthcheck greps `/proc/1/cmdline` for `queue:work` — the image
has `grep` but no `pgrep`/`ps` — and `deploy/deploy.sh` fails its health gate when
any container in `CONTAINERS` is not running and healthy, which is what makes a
dead worker visible instead of silent. The worker is also re-created onto the tag
being deployed, by `ensure_worker_on_latest`, for the same containerd image-store
reason `ensure_app_on_latest` exists for `app`.

All of it depends on one extension: without `pcntl`, `queue:work` ignores
SIGTERM, so `docker compose stop` kills a job mid-flight, `--timeout` never fires
and a hung job is never recovered. `deploy/docker/php.Dockerfile` installs it in
the same `docker-php-ext-install` line as `bcmath`/`intl`/`pdo_mysql`, and
`tests/Feature/Deploy/DeployConfigTest.php` fails if it is dropped.

`QUEUE_CONNECTION=database` in `deploy/.env.deploy.example` is what new
instances are written with by `deploy/provision-instance.sh`. An existing
instance's `.env` is gitignored and never rewritten by `deploy.sh` or by
re-running provisioning, so the live instance stays on `sync` (all dispatches
inline, the `worker` idle) until the operator performs the rollout below. Once
rolled out, data-transfer imports with Process In Queue, Google Contact exports
and free-form WhatsApp replies land in the `jobs` table and `worker` consumes
them. Outbound mail is not queued: every mail call site sends synchronously with
`Mail::send()`, and `ReportingTransport` logs a failed send at `ERROR` before
re-throwing it, so a broken relay is loud instead of becoming a `failed_jobs`
row (see "Mail: sending as a real domain" for how each caller handles the
re-thrown failure).

### Rolling an existing instance onto the database queue

Editing `deploy/.env.deploy.example` reaches no running instance: it is the
template a new instance's `.env` is written from. The live instance's
`/opt/sijilna/app/.env` was created while the template still said `sync`, and
neither `deploy.sh` (which checks out tags and recreates containers) nor a
re-run of `deploy/provision-instance.sh` (which never rewrites an existing
`.env`) changes it. Until the operator runs this rollout, `QUEUE_CONNECTION`
stays `sync` there: every dispatch runs inline and the `worker` idles.

On the host, from the instance directory (use `-p <project>` for another
instance):

```bash
cd /opt/sijilna/app
sudo python3 - <<'PY'
import re
from pathlib import Path
env = Path('/opt/sijilna/app/.env')
env.write_text(re.sub(r'^QUEUE_CONNECTION=.*$', 'QUEUE_CONNECTION=database', env.read_text(), flags=re.M))
PY
sudo docker compose -p sijilna -f deploy/docker-compose.yml \
  up -d --force-recreate app worker
sudo docker exec sijilna-web nginx -s reload
```

The in-place rewrite keeps the file's own inode, owner and mode; a `sed -i`
run as root can replace it with a root-owned file that breaks the container's
read of `.env`. Both `app` and `worker` have to be recreated: compose reads
`.env` at container creation, and the recreated `app` gets a new IP that nginx
only re-resolves on a reload. `up -d` alone keeps the old environment. Prove the
running container carries the value (never dump the whole environment):

```bash
sudo docker inspect sijilna-app \
  --format '{{range .Config.Env}}{{println .}}{{end}}' \
  | grep -E '^QUEUE_CONNECTION='
sudo docker compose -p sijilna -f deploy/docker-compose.yml exec -T app \
  setpriv --reuid=www-data --regid=www-data --clear-groups \
  php artisan tinker --execute="echo config('queue.default'), PHP_EOL;"
```

The first prints `QUEUE_CONNECTION=database`, the second `database`; `app`'s
scheduler and dispatch path and the `worker` both read that value. Freshly
provisioned instances already have it from the template.

### Failed queue jobs

When a worker gives up on a job (one attempt, `--tries=1`), Laravel records it in
`failed_jobs` and `App\Listeners\ReportFailedQueueJob` writes one structured
`ERROR` line to the application log — job class, connection, queue, exception
class and the exception's first line, never the serialized job payload. That is
deliberately a log line, not a Sentry error event: a transient provider refusal
is an operational condition, and reporting every failed job would turn noise
into pages (`.agents/context/errors/observability-alert-traps.md`).

Inspect failures without changing anything, from the deployed stack:

```bash
sudo docker compose -p sijilna -f deploy/docker-compose.yml exec -T app \
  setpriv --reuid=www-data --regid=www-data --clear-groups \
  php artisan sijilna:queue-failed
# id, uuid, connection, queue, job class, failed_at, first exception line
# exits 1 while any failed job exists, so it works as a check; no payload printed

sudo docker compose -p sijilna -f deploy/docker-compose.yml exec -T app \
  setpriv --reuid=www-data --regid=www-data --clear-groups \
  php artisan queue:failed
# Laravel's listing of the same rows (ID, connection, queue, class, failed_at)
```

`grep 'Queued job failed' storage/logs/laravel-*.log` finds the same event with
the exception message. After fixing the cause, retry or flush only
deliberately: `queue:retry <uuid>` re-runs the job and `queue:flush` deletes every
failed row.

## Logs, retention, uploads and disk growth

Four different logs grow on an instance, and each has its own stated retention;
none of them is the image's or the container's problem to solve by accident.

| Log | Where it lands | Retention |
| --- | --- | --- |
| Application (Laravel) | `storage/logs/laravel-<date>.log` in the checkout | **Newest 14 daily files** (`LOG_DAILY_DAYS`): on the first write of a new day the rotating handler deletes every daily file past the newest 14, which at one file per day is a 14-day retention (a day with no log write produces no file) |
| Container stdout (nginx access/error, PHP errors, MySQL, the worker) | Docker's json-file driver on the host | **10 MiB x 5 files per container** (`x-sijilna-logging` in `deploy/docker-compose.yml`), about 50 MiB per container at most |
| Deploy log | `/var/log/sijilna-deploy.log` on the host | Capped in place at 1 MiB by `deploy.sh` itself (`cap_log`, newest half kept); it needs no host logrotate and no write access to `/var/log` |
| Scheduler / unit output | The systemd journal | The journal's own host-wide rotation; nothing here adds a second mechanism |

The application log is the change worth naming: the `stack` channel used to end
at Laravel's `single` handler, so `storage/logs/laravel.log` grew without limit
on every instance. It now ends at `daily` (`config/logging.php`), and the
retention is raised or lowered with `LOG_DAILY_DAYS` in the instance's `.env`
followed by recreating `app` and `worker`. An instance upgraded in place keeps
its old unbounded `laravel.log`: the handler stops writing it, nothing deletes
it, and removing that one file by hand is the whole migration. The `emergency`
channel still names that path for bootstrap-time failures Laravel reports
outside the channel stack.

Uploads and generated files do not live in the image. `app` and `worker`
bind-mount the checkout's `storage/` directory (`../storage` in
`deploy/docker-compose.yml`), so activity attachments, imported files, avatars,
mail attachments and every other file the `public` disk stores survive an image
rebuild, a container recreate and a `deploy.sh` tag checkout — the checkout
directory is preserved across deploys and `git checkout` does not delete the
ignored `storage/` contents. Quote and dashboard PDFs are generated per request
(and, for an emailed quote, built in memory for the attachment); nothing
generated is stored only inside a container layer. A second instance gets its
own instance directory and therefore its own `storage/`; two instances never
share one. The one thing that must never happen to this directory is the
volume-prune family of commands, which destroy the database volume beside it —
see "What it never does" in `deploy/deploy.sh`.

The disk itself is watched by `scripts/check-disk-usage.sh`, a threshold check
rather than a dashboard: it prints one line per watched path and, at or above
the threshold (default 85 percent), sends one Telegram alert through the same
credentials `deploy.sh` uses, then exits non-zero so the unit shows failed
without anyone reading the message. A one-alert-per-day cooldown per path
(`DISK_ALERT_COOLDOWN_SECONDS`, default 86400) keeps an hourly timer from
repeating itself into a muted chat. Exit codes are `0` below threshold, `1` at
or above it, and `2` when a path cannot be measured — an unreadable disk is a
failure, never a pass. Configuration is by environment (`DISK_WARN_PERCENT`,
`DISK_CHECK_PATHS`, `DISK_ALERT_ENV`, `DISK_ALERT_STATE_FILE`) or by flags
(`--threshold`, repeatable `--path`); `--dry-run` sends nothing and touches no
state file, and is the proof path:

```bash
bash scripts/check-disk-usage.sh --threshold 100   # below any real breach: exit 0
bash scripts/check-disk-usage.sh --threshold 0 --dry-run
# DISK ALERT: / is NN% used (... KiB available), threshold 0%
# alert: dry-run, would send for /: ...                # exit 1
```

Install the hourly user timer the same way as the backup units (`@CHECKOUT@`
is this checkout's absolute path on the instance host):

```bash
mkdir -p ~/.config/systemd/user
sed "s|@CHECKOUT@|$PWD|g" scripts/systemd/sijilna-disk-check.service \
  > ~/.config/systemd/user/sijilna-disk-check.service
sed "s|@CHECKOUT@|$PWD|g" scripts/systemd/sijilna-disk-check.timer \
  > ~/.config/systemd/user/sijilna-disk-check.timer
systemctl --user daemon-reload && systemctl --user enable --now sijilna-disk-check.timer
systemctl --user list-timers sijilna-disk-check.timer   # next/last run, not silence
```

Watching `/` also watches the database volume and `storage/`, because on this
host they share the one disk; point `DISK_CHECK_PATHS` at the instance
directory as well when an instance disk is mounted separately.

## Verify

```bash
# 1. nginx is on loopback only, and it is the expected one
ss -ltnp | grep ':3102'          # must show 127.0.0.1:3102, never 0.0.0.0:3102

# 2. The app answers locally
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:3102/admin/login   # 200
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:3102/up            # 200
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:3102/build/manifest.json  # 200

# 3. The tunnel leg works, and every URL it serves is https
curl -s -o /dev/null -w '%{http_code}\n' https://crm.mohamedlabs.com/admin/login   # 200
curl -sI https://crm.mohamedlabs.com/admin/login | grep -i '^location:'      # expect https://, not http://
curl -s -o /dev/null -w '%{http_code}\n' https://crm.mohamedlabs.com/             # 302 -> .../admin/login
curl -s -o /dev/null -w '%{redirect_url}\n' https://crm.mohamedlabs.com/          # must start with https://

#    Mixed content is the failure APP_FORCE_HTTPS exists to prevent, so count the
#    schemes the login page actually emits instead of trusting the flag.
curl -s https://crm.mohamedlabs.com/admin/login | grep -c 'http://'          # 0
curl -s https://crm.mohamedlabs.com/admin/login | grep -c 'https://'         # non-zero

# 3b. Security headers and the Secure session cookie. Neither can be proven by a
#     PHP test: one is an nginx directive, the other a cookie attribute decided at
#     runtime. Only a response proves them.
curl -sI https://crm.mohamedlabs.com/admin/login | grep -iE \
  '^(strict-transport-security|x-frame-options|x-content-type-options|referrer-policy|permissions-policy):'
#     five lines; Strict-Transport-Security: max-age=15552000
curl -sI https://crm.mohamedlabs.com/admin/login | grep -ci '^content-security-policy:'   # 0 -- deferred on purpose, read the comment in deploy/docker/nginx.conf
curl -sI https://crm.mohamedlabs.com/admin/login | grep -i '^set-cookie:' | grep -ci '; secure'   # 1; 0 means SESSION_SECURE_COOKIE is not true in .env
#     The /build/ and /storage/ locations declare their own add_header, which makes
#     nginx drop the inherited set -- this line is what catches that regression.
curl -sI https://crm.mohamedlabs.com/build/manifest.json | grep -ci '^x-content-type-options:'   # 1

# 4. Containers, including the database healthcheck
sudo docker compose -f deploy/docker-compose.yml ps          # all four Up; db, worker and web (healthy)

# 4b. Monitoring: Uptime Kuma checks https://crm.mohamedlabs.com/admin/login every
#     60s (monitor 11, Telegram on failure). A DOWN there while the stack is up
#     means the tunnel, not the app.

# 4c. The served nginx.conf is the one in the checkout. A single-file bind mount
#     pins an inode, so this can differ from the checked-out file -- see "The
#     single-file mount trap" below. deploy.sh reconciles and gates on this; here
#     it is by hand.
sha256sum /opt/sijilna/app/deploy/docker/nginx.conf
docker exec sijilna-web sha256sum /etc/nginx/conf.d/default.conf 2>/dev/null
docker exec sijilna-web nginx -T 2>/dev/null | grep -c 'add_header'   # what nginx PARSED

# 5. Count rows, not tables: the installer seeded an admin, so this is >= 1
sudo docker compose -f deploy/docker-compose.yml exec -T db sh -c \
  'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" -N -e "select count(*) from users;" "$MYSQL_DATABASE"'

# 6. Errors from the app container (PHP warnings land here, not on the page)
sudo docker compose -f deploy/docker-compose.yml logs --tail=60 app

# 6b. The leak check. /up is public through the tunnel, so its body must never
#     carry a version -- that string is free reconnaissance the moment an advisory
#     lands. This is the assertion to re-run after anything touches the route.
curl -s https://crm.mohamedlabs.com/up    # {"status":"up"}  -- no version, by design

#     A local probe proves nothing about the version, and must not be read as if
#     it did: deploy/docker/nginx.conf sets X-Forwarded-For on every PHP request,
#     unconditionally, so the version is withheld from every request that reaches
#     the app through nginx -- from 127.0.0.1:3102 included. That header is
#     load-bearing security, not tidiness: tunnel traffic arrives from the
#     cloudflared container, so its peer address already looks private, and this
#     is the only thing between the version and the internet. Only `php artisan
#     serve`, with no nginx in front, ever reaches the disclosing branch.
curl -s http://127.0.0.1:3102/up          # {"status":"up"}  -- nginx supplied the header

#     So the running version is proved from the host, not from /up:
cat /opt/sijilna/deployed-tag             # the tag deployed, and it must name the tag you meant
#     That file is written by deploy/deploy.sh only after the health gate passes,
#     and reverted when a run rolls back, so it cannot record a version the
#     instance is not running. The commit follows the tag:
git -C /opt/sijilna/app rev-parse --short HEAD   # the commit that tag checked out
#     The version the code reports is the tag's own changelog heading: the newest
#     released `## **vX.Y.Z ...**` in CHANGELOG.md must equal 'v'.Core::SIJILNA_VERSION,
#     which tests/Feature/VersionParityTest.php enforces, so a heading that drifts
#     fails the suite instead of misleading this reading.

# 6c. The header, not the peer, withholds it: the version must disappear when one is
#     present, whatever address the request arrived from.
curl -s -H 'X-Forwarded-For: 203.0.113.9' http://127.0.0.1:3102/up   # {"status":"up"}

# 6d. The login limiter sees the real client, not the tunnel. Exhaust it from one
#     real address (20 failed logins with rotating emails, then a 21st): the 21st
#     is 429, and a second real address is not. This is the runtime proof no test
#     can make, because it depends on what cloudflared actually sends.
curl -s -c /tmp/c.jar https://crm.mohamedlabs.com/admin/login -o /tmp/login.html
TOKEN=$(grep -o 'name="_token" value="[^"]*"' /tmp/login.html | sed 's/.*value="//; s/"//')
for i in $(seq 1 21); do curl -s -o /dev/null -w "%{http_code} \n" -b /tmp/c.jar -c /tmp/c.jar --data-urlencode "email=spray$i@example.invalid" --data-urlencode "password=wrong" --data-urlencode "_token=$TOKEN" https://crm.mohamedlabs.com/admin/login; done   # 21st: 429
#     Repeat the last request from a second real address, from a device on a different network (e.g. phone on mobile data): not 429, a different bucket.
curl -s https://crm.mohamedlabs.com/up    # {"status":"up"} -- still no version through the tunnel

# 7. The scheduler is being called. A tick from the last minute is the only
#    proof; a scheduled feature with no tick never fires and says nothing about
#    it. See "The scheduler must be called every minute".
systemctl list-timers sijilna-schedule.timer
journalctl -u sijilna-schedule.service -n 5
date -u
```

Log in at `https://crm.mohamedlabs.com/admin/login` with the administrator that
was created. A page that renders is not proof: log in, then open Dashboard and
one record, because auth and session handling touch the database and storage.

What the first real deploy (2026-10-20) produced, as the baseline to compare
against: a fresh schema of **61 tables**, exactly **1** row in `users`, a
`storage/installed` marker, `core_config installation.completed=1`, the Sijilna
brand rows seeded by `sijilna:brand`, `/admin/login` **200**, `/` **302** to
`https://crm.mohamedlabs.com/admin/login`, a real cookie-jar login **302** →
`/admin/dashboard` **200** with **125** `https://` asset URLs and **zero**
`http://` ones — the count that matters, because a tunnel terminates TLS and
hands nginx plain HTTP, which is exactly the mixed content `APP_FORCE_HTTPS`
exists to prevent.

## Second instance

A second instance is another client, a test copy, or a staging stack on the same
host. It is the same application, the same image build and the same four
services — what differs is the identity, and the identity is seven `SIJILNA_*`
keys in `deploy/.env`:

When the second instance is the staging stack, [staging.md](staging.md) is
its difference list against production and its release-rehearsal procedure;
[staging-rehearsal.sh](staging-rehearsal.sh) runs the credential-free part of
a rehearsal (provision dry run, compose render, loopback probes) without
writing or starting anything.

| `deploy/.env` key | Compose uses it for | Live instance (default) | `crm-test` |
| ----------------- | ------------------- | ----------------------- | ---------- |
| `SIJILNA_PROJECT` | compose project name (and the `sijilna_default` network) | `sijilna` | `sijilna-test` |
| `SIJILNA_DB_CONTAINER` | `db` container name | `sijilna-db` | `sijilna-test-db` |
| `SIJILNA_APP_CONTAINER` | `app` container name | `sijilna-app` | `sijilna-test-app` |
| `SIJILNA_WEB_CONTAINER` | `web` container name | `sijilna-web` | `sijilna-test-web` |
| `SIJILNA_IMAGE` | image name (the tag is always `:latest`) | `sijilna-app` | `sijilna-test-app` |
| `SIJILNA_DB_VOLUME` | the MySQL data volume | `sijilna-db-data` | `sijilna-test-db-data` |
| `SIJILNA_WEB_PORT` | published loopback port | `3102` | `3103` |

On the live instance all seven keys are **absent** from `deploy/.env`, and that
is the contract: their defaults — the third column — are exactly what
`/opt/sijilna` resolves to today. Do not fill them in "for clarity": an `.env`
that names them differently starts a different stack against a different
volume. `deploy/deploy.sh` keeps rolling back onto containers whose names it
hardcodes (`sijilna-db`, `sijilna-app`, `sijilna-web`), so those defaults are
load-bearing in more than one place.

That contract is enforced rather than merely documented. A run of
`/opt/sijilna/deploy.sh` **refuses to do anything** when one of the seven
instance-identity keys appears in `/opt/sijilna/app/.env` — or when one is
exported into its own environment — naming the keys and the file before it
fetches, dumps, builds or restarts anything, and alerting once on Telegram.
Feature and config flags such as `SIJILNA_MARKETING_HOME`, `SIJILNA_DEMO_*` and
`SIJILNA_BRAND_*` are legitimate live configuration and do not refuse a deploy.
Every compose call it makes is run as `docker compose -p sijilna …`, so an
exported `COMPOSE_PROJECT_NAME` (which outranks the file's `name:`) cannot move
the stack either. Commenting the identity keys out is the fix; there is no flag
that skips the check, deliberately — the check is the margin between one stray
key and an `up -d` that brings the project up on an empty volume next to the
live one.

### Provision it

```bash
# 1. Resolve and check. Writes nothing, clones nothing, starts nothing.
sudo SIJILNA_INSTANCE_HOSTNAME=crm-test.mohamedlabs.com \
     SIJILNA_INSTANCE_DIR=/opt/sijilna-test/app \
     SIJILNA_PROJECT=sijilna-test \
     SIJILNA_WEB_PORT=3103 \
     SIJILNA_DB_NAME=sijilna_test \
     SIJILNA_DB_USER=sijilna_test \
     SIJILNA_ADMIN_EMAIL='admin@client.test' \
     SIJILNA_ADMIN_PASSWORD='<chosen>' \
     bash deploy/provision-instance.sh --dry-run

# 2. The same command without --dry-run provisions the instance.
```

Run it from a checkout of this repository (any clone works — the script clones
its own checkout into `SIJILNA_INSTANCE_DIR`, so it does not matter where you
invoke it from). Values come from the environment and never from argv, because a
password in argv is a password in `ps`, in `/proc/<pid>/cmdline` and in the
shell history. Missing ones are reported together, before anything is written.

Required: `SIJILNA_INSTANCE_HOSTNAME`, `SIJILNA_INSTANCE_DIR`, `SIJILNA_PROJECT`,
`SIJILNA_WEB_PORT`, `SIJILNA_DB_NAME`, `SIJILNA_DB_USER`, plus
`SIJILNA_ADMIN_EMAIL` / `SIJILNA_ADMIN_PASSWORD` **while the instance has no
`storage/installed` marker and no pair recorded in `.env`** — on a re-run the
pair is neither asked for nor used.

Optional: `SIJILNA_DB_PASSWORD` and `SIJILNA_DB_ROOT_PASSWORD` (otherwise 48
hex characters are generated; in external-MySQL mode `SIJILNA_DB_PASSWORD` is
required and never generated — see "External MySQL" below),
`SIJILNA_DB_HOST` and `SIJILNA_DB_PORT` (a pre-existing MySQL server instead of
the bundled db container; unset keeps the bundled stack), `SIJILNA_REPO_URL` and `SIJILNA_GIT_REF`
(defaults `git@github.com:mhmd-ashrf-saad/crm-platform.git` and `main`, so a
private clone needs the deploy key described under "What lives where"),
`SIJILNA_HEALTH_ATTEMPTS` / `SIJILNA_HEALTH_INTERVAL`, `SIJILNA_MIN_FREE_MB`,
`SIJILNA_STOP_AFTER_ENV=1` (write and harden `.env`, then stop before building),
and `SIJILNA_ALLOW_MAIN_INSTANCE=1`.

What it does, in order: validate every input → refuse any identity that already
belongs to someone else → clone or reuse the checkout → write `.env` from
`deploy/.env.deploy.example` (fresh `APP_KEY`, fresh database passwords,
`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<hostname>`, a
per-instance `SESSION_COOKIE`) → symlink `deploy/.env` → hand `.env` to
`uid:<deploy user> gid:33` at mode `640` → `docker compose up -d --build` →
health-gate `http://127.0.0.1:<port>/admin/login` for up to six minutes →
prove the running application is in production with debug off and that its
error page carries no stack trace → print every value it resolved.

It refuses, before writing anything, when: a required variable is missing; the
project name is not a valid compose project name; the database name or user
contains anything but `[A-Za-z0-9_]`; the port is not a number in range; the
hostname carries a scheme or a path; `SIJILNA_INSTANCE_DIR` is not an absolute
path or is `/opt/sijilna`; the project name is `sijilna` (the live instance);
`COMPOSE_PROJECT_NAME` is set in the environment (it outranks both
`SIJILNA_PROJECT` and the compose file's `name:`, so it would start a different
project than the one just validated — `unset` it); `SIJILNA_ADMIN_EMAIL` is not a
plain dotted email address (it is the one value written into `.env` that an
operator types freely, and a newline in it would inject a second `.env` line); a
container name, the data volume or the host port is already owned by **another**
compose project, or a container of the same project name was created from a
**different checkout** (ownership is read from the
`com.docker.compose.project` and `com.docker.compose.project.working_dir` labels,
so a stopped container and a bare volume count too); or an existing `.env` records
`APP_DEBUG=true`, an `APP_ENV` other than `production`, or an `APP_FORCE_HTTPS`
that is none of `true`, `True`, `TRUE` or `1` — the spellings the check accepts
as true.

It never runs `docker volume prune`, `docker system prune`, `docker compose
down -v`, or `rm -rf` on a volume, and it never rewrites an existing `.env`: the
`APP_KEY` and the generated database passwords are the ones the existing data
volume was created with.

### Re-running is the update path

Re-running the same command is safe and is how this instance gets new code:
the checkout is reused (never fetched, checked out or cleaned — it may be
running), `.env` is left byte-identical, `storage/installed` keeps the installer
from running again, and the administrator is not recreated. `up -d --build`
rebuilds the image only when its inputs changed; the `app` container is moved
onto the new image explicitly, because on this host's containerd image store
`up -d` alone can leave the old container running (same defect `deploy.sh`
handles — see "The containerd image-store trap").

### External MySQL: a server that already has one

Setting `SIJILNA_DB_HOST` (and optionally `SIJILNA_DB_PORT`, default 3306)
points the instance at a pre-existing MySQL server instead of creating the
bundled `db` container and its volume (crm-s42):

```bash
sudo SIJILNA_INSTANCE_HOSTNAME=crm-test.mohamedlabs.com \
     SIJILNA_INSTANCE_DIR=/opt/sijilna-test/app \
     SIJILNA_PROJECT=sijilna-test \
     SIJILNA_WEB_PORT=3103 \
     SIJILNA_DB_HOST=127.0.0.1 \
     SIJILNA_DB_PORT=3306 \
     SIJILNA_DB_NAME=sijilna_test \
     SIJILNA_DB_USER=sijilna_test \
     SIJILNA_DB_PASSWORD='<the existing server user's password>' \
     SIJILNA_ADMIN_EMAIL='admin@client.test' \
     SIJILNA_ADMIN_PASSWORD='<chosen>' \
     bash deploy/provision-instance.sh
```

What changes and what does not:

- **No `db` container, no volume.** `deploy/docker-compose.external-db.yml`
  is layered over the main file: the `db` service gets a profile that is
  never activated and `depends_on` is reset on `app`/`worker`. The main
  compose file is unchanged, so the bundled stack (and the live instance)
  resolves byte-identically. Every later compose command for an external
  instance must include `-f deploy/docker-compose.external-db.yml` after the
  main file — without it, compose starts the bundled db on an empty volume
  beside your server. The script prints this in its closing next-steps.
- **The server must be reachable from inside the containers.** A loopback
  `SIJILNA_DB_HOST` is written into `.env` as `host.docker.internal` (127.0.0.1
  inside a container is the container), and the override maps that name to
  the host gateway. So the server must listen on an interface the docker
  bridge can reach — `bind-address=127.0.0.1` alone is not enough — and the
  database user's grant must cover that origin (a user created only for
  `'localhost'` cannot sign in from a container; `'%'` or the bridge subnet
  can). A non-loopback address is used as given. The same reachability rule
  applies when the pre-existing server is itself a container: publishing its
  port on `127.0.0.1` alone is not reachable through the host gateway (the
  connection times out) — publish it on the bridge gateway address as well.
- **The user is yours to create; the database may be.** Provisioning creates
  no server user and needs `SIJILNA_DB_PASSWORD` explicitly on a fresh
  instance (it is never generated, because a generated one would not match
  the server). If the named database does not exist, a real run creates it
  with `CREATE DATABASE IF NOT EXISTS` when the credentials may; `--dry-run`
  only reports. If they may not, it refuses with the `CREATE DATABASE`
  statement for a privileged account to run.
- **An empty target, or this instance's own database — nothing else.** Before
  anything is built or started the script probes the server, signs in, and
  counts the target database's tables. A non-empty target with no
  `storage/installed` marker refuses: a first boot would run the installer,
  and its `migrate:fresh` drops every table in that database. With the marker
  present the database is treated as this instance's own and reused as-is.
  No other database on the server is named in any statement, and the only
  write ever made there is the `CREATE DATABASE IF NOT EXISTS` above.
- **`DB_ROOT_PASSWORD` becomes a placeholder.** Compose still interpolates
  it from the base file even though no `db` service starts, so a fresh
  external `.env` carries a generated value that nothing uses. It is not a
  credential for your server — that is `DB_USERNAME`/`DB_PASSWORD`.

The preflight signs in from the host, which proves the host-side path; the
health gate (200 on `/admin/login`, production mode, no debug trace) is what
proves the container-side path end to end, because the entrypoint refuses to
serve until MySQL answers on the address the containers resolved.

### The tunnel rule and the DNS record are yours to add

The script does not touch Cloudflare, and must not: the zone and the tunnel
belong to the vault, not to this repository. Two host-level things make
`https://crm-test.mohamedlabs.com` resolve to this instance.

**1. A DNS record.** A proxied `CNAME` for the hostname's first label in zone
`mohamedlabs.com`, pointing at the tunnel:

```text
crm-test  CNAME  9de8ce79-ea20-4cb0-9720-ee5d54272a46.cfargotunnel.com  (proxied)
```

**2. An ingress rule above the catch-all**, in tunnel `homelab-demos`. Order is
the whole semantics — the first rule whose hostname matches wins, and a rule
below `service: http_status:404` never fires:

```yaml
# config.yml form (a config-file-managed tunnel)
  - hostname: crm-test.mohamedlabs.com
    service: http://127.0.0.1:3103
```

```text
# dashboard form (tunnel homelab-demos -> Public Hostnames -> Add a public hostname)
Subdomain:   crm-test
Domain:      mohamedlabs.com
Path:        (empty)
Service:     HTTP
URL:         127.0.0.1:3103
```

This tunnel is managed remotely, so the dashboard is the live surface: adding
the rule there is version 3 of the configuration, and the existing
`crm.mohamedlabs.com` → `http://localhost:3102` and `demo1` rules stay as they
are. `localhost` and `127.0.0.1` are interchangeable here because `cloudflared`
runs on the same host as the containers.

The tunnel forwards plain HTTP, so nginx never terminates TLS; that is why the
script writes `APP_FORCE_HTTPS=true` — without it Laravel emits `http://` asset
URLs and the browser blocks them as mixed content.

### Verify the second instance

```bash
# 1. loopback only, on its own port
ss -ltnp | grep ':3103'                    # 127.0.0.1:3103, never 0.0.0.0:3103

# 2. it answers locally
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:3103/admin/login    # 200
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:3103/up             # 200

# 3. four containers, and only this instance's. The -p is not optional: an
#    exported COMPOSE_PROJECT_NAME outranks the compose file's name: (and the
#    --env-file value), so a command without -p would show -- or act on -- the
#    wrong project.
sudo docker compose -p sijilna-test --env-file /opt/sijilna-test/app/.env \
  -f /opt/sijilna-test/app/deploy/docker-compose.yml ps

# 4. it did not disturb the live instance: its four containers are untouched
sudo docker inspect -f '{{.Name}} started={{.State.StartedAt}}' \
  sijilna-db sijilna-app sijilna-worker sijilna-web

# 5. the tunnel leg, once the rule and the DNS record exist
curl -s -o /dev/null -w '%{http_code}\n' https://crm-test.mohamedlabs.com/admin/login   # 200
curl -s -o /dev/null -w '%{redirect_url}\n' https://crm-test.mohamedlabs.com/          # https://...

# 6. rows, not tables: the installer created one administrator. Same -p rule as
#    step 3: without it an exported COMPOSE_PROJECT_NAME resolves this to the
#    live project, where the `db` service name is the live database.
sudo docker compose -p sijilna-test --env-file /opt/sijilna-test/app/.env \
  -f /opt/sijilna-test/app/deploy/docker-compose.yml exec -T db sh -c \
  'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" -N -e "select count(*) from users;" "$MYSQL_DATABASE"'
```

Then log in at `https://crm-test.mohamedlabs.com/admin/login`. A page that
renders is not proof: log in, then open Dashboard and one record.

### What is NOT automated for a second instance

All four of these are per-instance host work, and none of them is done by the
script:

1. **Memory.** This host is 4 GB and one stack measures about 470 MB RSS. A
   second stack is another ~470 MB, and the ceilings in `deploy/docker/` were
   sized for one. Before adding an instance here, lower `pm.max_children` (4) in
   `deploy/docker/php-fpm.conf` **in the repository** and commit it — do not
   hand-edit `/opt/sijilna/app`, a dirty tracked file is a hard stop for
   `deploy.sh` — then rebuild both stacks. The script warns when less than
   `SIJILNA_MIN_FREE_MB` (default 1500) of memory is available; it does not
   refuse, because that judgement belongs to the operator. Watch `free -m`
   after the first boot: swap pressure is what makes the OOM killer choose a
   victim, and the victim can be the live instance's PHP-FPM workers.
2. **Backups.** The nightly restic run stages `/opt/sijilna` and, via
   `deploy/backup-databases.sh`, dumps every database in that instance's
   container. It still does not know about a second instance: call the same
   script for it from `/opt/homelab/homelab-backup.sh` with its own container
   and staging directory (`SIJILNA_DB_CONTAINER=sijilna-test-db
   SIJILNA_STAGING_DIR=/var/lib/homelab-staging/sijilna-test-databases bash
   deploy/backup-databases.sh`) and add that directory to the restic set,
   before the second instance holds anything worth keeping.
3. **The deploy pipeline.** `deploy/deploy.sh` is written for exactly one
   instance: it hardcodes `sijilna-db` / `sijilna-app` / `sijilna-web`, the
   `sijilna-app` image, `HEALTH_URL=http://127.0.0.1:3102/admin/login`, the state
   file `/opt/sijilna/deployed-tag` and a `sijilna-deploy.timer`. A second
   instance has **no automatic deploy**; re-running
   `deploy/provision-instance.sh` is its update path, and it is safe to run at
   any time for exactly the reasons listed under "Re-running is the update
   path". Nothing about `crm.mohamedlabs.com` changes when it runs.
4. **Monitoring.** Uptime Kuma monitor 11 covers `crm.mohamedlabs.com` only. Add
   a monitor for the new hostname if it matters.

### Destroying a second instance, deliberately

There is no non-destructive way to remove an instance: its database lives in
its own named volume. Export what matters first, then — and only then — from the
instance's own checkout:

```bash
cd /opt/sijilna-test/app
sudo docker compose -p sijilna-test --env-file .env -f deploy/docker-compose.yml down -v   # deletes sijilna-test-db-data
```

Never run this (or any other `docker compose` command here) without `-p`: an
exported `COMPOSE_PROJECT_NAME` outranks the compose file's `name:` and the
`--env-file` value, so a `-p`-less command would act on a different project than
the one you are looking at — and `down -v` is the one command that deletes a
volume.

`-v` is the whole point (the volume is the data) and there is no undo. Confirm
the volume name in the command's output before you type it, and never run it in
`/opt/sijilna`: that volume is the live demo's database.

## Mail: sending as a real domain

An instance that cannot send mail still looks healthy: it boots, it logs in, and
every email-shaped feature reports success. What made that possible here was not
one bug but three layers of silence, all now removed:

| Layer | What it did | Where it is fixed |
| ----- | ----------- | ----------------- |
| `MAIL_MAILER=log` in this template | the `log` driver **cannot fail**: the message is written to `storage/logs/laravel.log`, the send returns success, and nothing is delivered | this template now ships `smtp`, and a production instance booted with `log`/`array`/`null` writes a **critical** log line on every boot |
| `MAIL_HOST=mailhog`, a container that was never created | every send was a connection refusal | the development `.env` points at a real relay |
| `catch (\Exception $e) {}` around `Mail::send()` in `packages/Webkul/Automation/src/Helpers/Entity/*` | the workflow "send email to person / sales owner" action threw the failure away: no log line, no failed job, no session flash | `app/Support/Mail/ReportingTransport` reports the failure at error level *before* re-throwing it, so a swallow can no longer hide it. Four core Automation files (`packages/Webkul/Automation/src/Helpers/Entity/{Activity,Lead,Person,Quote}.php`, seven call sites) were deliberately edited to call `Mail::send()` instead of `Mail::queue()`, alongside `packages/Webkul/Marketing/src/Helpers/Campaign.php` and `packages/Webkul/Admin/src/Http/Controllers/Settings/UserController.php` (one each, nine call sites in all); `packages/Webkul/Marketing/src/Console/Commands/CampaignCommand.php` separately now returns exit 1 when processing throws. All are recorded in `.agents/context/guides/rebrand-boundary.md` |

`storage/logs/laravel.log` is now where a broken transport shows up, at `ERROR`, with
the mail server's own words — the same text `make mail-test` prints.

### Configure a provider

`.env` holds the mail configuration; `deploy/.env.deploy.example` documents each key.
The short version, for Brevo:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=        # Brevo -> SMTP & API -> SMTP: account email, or xxxxxxxx@smtp-brevo.com
MAIL_PASSWORD=        # the SMTP *key* from that screen (xsmtpsib-...), not the account password
MAIL_FROM_ADDRESS=support@mohamedlabs.com
MAIL_DOMAIN=mohamedlabs.com
```

Three things have to be true before a message is accepted, and they fail in this
order — which is why the exact reply matters more than "mail is broken":

1. **The sending IP is allowed to use the key.** Brevo keys can be restricted to
authorized IPs; a connection from anywhere else is refused at `AUTH` time with
`525 5.7.1 Unauthorized IP address`. Fix it at Brevo -> SMTP & API -> SMTP ->
Authorized IPs, adding the instance's public egress IP. Nothing about the
domain matters until this passes.
2. **The credentials are right.** A wrong or revoked key gives
`535 Authentication failed`.
3. **The sender is verified.** `550`/`553` mean `MAIL_FROM_ADDRESS` is not a
verified sender at the provider, or its domain is not authenticated yet (next
section).

Mail is synchronous and `QUEUE_CONNECTION` does not affect it: every
application call site uses `Mail::send()`, and `ReportingTransport` writes the
transport error to the application log at `ERROR` before re-throwing it. The
failure contract after that re-throw differs by caller:

- `campaign:process` exits non-zero (exit 1), so the scheduler's
  `sentryMonitor()` sees the failure.
- Workflow mail actions (`packages/Webkul/Automation/src/Helpers/Entity/*`)
  keep their upstream empty catch, so the action does not fail; the failure
  still appears at `ERROR` in the log.
- Creating a user catches the failure, `report()`s it, and still returns
  success — the account exists even when the notification cannot be sent.

The `database` queue is for non-mail jobs only — see "The queue worker" and
"Failed queue jobs".

### Prove delivery

```bash
# from the checkout (reads this checkout's .env)
make mail-test MAIL_TO=you@example.com

# inside the deployed stack (reads /var/www/html/.env)
sudo docker compose -f deploy/docker-compose.yml exec app \
  env MAIL_TO=you@example.com php scripts/mail-test.php
```

A mail `.env` edit is invisible to both commands until the app container is
**recreated** — `restart app` reuses the old environment and `config:clear` does
not touch it. See "A `.env` edit does nothing until the app container is
recreated" under Update before you conclude that the provider is refusing you.
`scripts/mail-test.php` sends through the configured transport, not a fake. It
prints the resolved host, port, encryption and From address, then the SMTP
conversation with the credential lines stripped (verified: the script counts
remaining occurrences of the username and password in its own output and refuses
to call the run clean if either is present), and it exits non-zero when the
server refuses the message. Exit `2` means no valid recipient was given, so
nothing was attempted.

A run that reaches the relay ends with the relay's queue id, for example
`250 2.0.0 Ok: queued as <id>`. A run that does not ends with the server's code:
`525`/`535`/`550` per the list above, or `Connection could not be established`
when nothing is listening / DNS or egress is blocked.

Do not treat a green `make mail-test` as "the client will see it": it proves the
relay accepted the message. Landing in the inbox is the records below. For a
new instance, work the ordered checklist in
[`docs/ops/email-deliverability.md`](../docs/ops/email-deliverability.md)
(sender inventory and the provider IP allow-list before the first send, SPF,
DKIM, the DMARC ramp, seed-matrix proof); this section keeps the vendor
instance's measured record.

### Deliverability records at Cloudflare

Measured on `mohamedlabs.com` on 2026-10-23, **after** the domain was
authenticated in Brevo. Brevo created most of the records below itself through
its Cloudflare integration, and its "Authenticate this domain" check reports
every one of them green. What Brevo does **not** touch is an SPF record that
already exists — it will not de-authorize a domain's other senders — so SPF is
the one record a human still changes by hand.

| Record | Created by | State now |
| ------ | ---------- | --------- |
| `brevo-code` TXT at `@` | Brevo | published — proves domain ownership, signs nothing |
| `brevo1._domainkey` CNAME | Brevo | published; target serves a live 2048-bit key |
| `brevo2._domainkey` CNAME | Brevo | published; target serves a live 2048-bit key |
| `_dmarc` TXT | Brevo | published, `p=none`, reports go to Brevo |
| SPF TXT at `@` | a human, by hand | includes `spf.brevo.com` |

**What this does and does not prove.** The only delivery claim proven here is
that the relay accepted a message — an SMTP `250 2.0.0 Ok: queued as <id>`.
These records make inbox placement possible; nobody has yet observed one of these
messages arriving in an inbox, so placement stays unproven until someone reads
the received message's own headers. The `crm-dto` close reason (2026-10-23)
records the same day's sending-path proof in shorthand ("template arrived" =
the rendered mail reached the relay); the placement claim above governs, and
[`docs/ops/email-deliverability.md`](../docs/ops/email-deliverability.md)
reconciles the two statements with their dates.

Read the current state with:

```bash
dig +short TXT mohamedlabs.com                       # SPF, plus this account's brevo-code TXT
dig +short CNAME brevo1._domainkey.mohamedlabs.com   # b1.mohamedlabs-com.dkim.brevo.com.
dig +short CNAME brevo2._domainkey.mohamedlabs.com   # b2.mohamedlabs-com.dkim.brevo.com.
dig +short TXT _dmarc.mohamedlabs.com                # v=DMARC1; p=none; rua=mailto:rua@dmarc.brevo.com
dig +short MX mohamedlabs.com                        # route1/2/3.mx.cloudflare.net (Email Routing)
```

**1. SPF — add Brevo to the existing record, never replace it.**

| Type | Name | Value |
| ---- | ---- | ----- |
| TXT | `@` | `v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all` |

Why: the record lists the servers allowed to send as this domain. The existing
`include:_spf.mx.cloudflare.net` is what authorizes Cloudflare Email Routing's
own outbound mail; `include:spf.brevo.com` adds Brevo's relays. A domain must
have **exactly one** SPF TXT record — a second one is a permanent
`permerror`, and every sender on the domain then fails — so this is an edit of
the existing value, not a new record. On this domain the include is already
present; on a fresh domain, append it. Copy the include Brevo prints in its
"Authenticate this domain" panel if it differs from `spf.brevo.com`.

**2. DKIM — two CNAMEs Brevo delegates, not a TXT at `mail._domainkey`.**

| Type | Name | Value |
| ---- | ---- | ----- |
| CNAME | `brevo1._domainkey` | `b1.mohamedlabs-com.dkim.brevo.com` |
| CNAME | `brevo2._domainkey` | `b2.mohamedlabs-com.dkim.brevo.com` |

For this account Brevo delegates DKIM by **CNAME**, and the target is Brevo's
per-domain name: the domain with its dots replaced by dashes. There is **no**
`mail._domainkey` TXT here, and a record at that name is wrong — an earlier
version of this page told you to publish a `brevo-code:<value>` TXT there, which
signs nothing and only makes a domain check look satisfied for the wrong reason.
The two CNAME targets serve the public half of Brevo's 2048-bit RSA key pair
(`k=rsa;p=MIIB…`, about 430 characters), and Brevo can rotate the key behind the
CNAME without any change in this zone. Do not copy key material into this
repository and do not invent a placeholder: a made-up key fails the signature
check exactly like a missing record. Keep both records **DNS only** (grey cloud)
— a proxied CNAME is answered by Cloudflare's edge, not by Brevo.

**3. DMARC — published at `p=none`, so read the reports.**

| Type | Name | Value |
| ---- | ---- | ----- |
| TXT | `_dmarc` | `v=DMARC1; p=none; rua=mailto:rua@dmarc.brevo.com` |

Why: it tells receivers what to do when SPF and DKIM disagree with the From
domain, and `rua` sends them aggregate reports. `p=none` only measures — with a
mailbox that also receives forwarded mail, moving straight to `quarantine` or
`reject` can silently bin legitimate messages. Watch the reports for a week or
two, then tighten to `p=quarantine`. The `rua` address here is the one Brevo
publishes for a domain it manages; if you would rather read the reports yourself,
add a second `mailto:` — and that mailbox must exist, because `rua` to a dead
address drops the reports while the record still looks fine.

**DKIM alone satisfies DMARC here, so SPF is reputation, not a blocker.** Brevo
signs with `d=mohamedlabs.com`, and this DMARC record uses the default relaxed
alignment (`adkim=r`). A validating DKIM signature from that domain is therefore
enough on its own: a message whose SPF result is `softfail` — all `~all` can
return for an IP the record does not name — still **passes DMARC**. That is why
the SPF include never surfaced as a failure: it cost an `spf=pass`, not the DMARC
verdict, and nothing is being rejected today for want of it. Add it anyway — it
makes the two signals agree instead of leaving receivers to weigh a softfail —
but treat it as a reputation improvement, not urgent breakage.

**The risk in editing SPF here.** `mohamedlabs.com` already sends mail through
Cloudflare Email Routing (its MX points at `route*.mx.cloudflare.net`). Email
Routing does not need the domain's own SPF to forward, but anything else that
sends as this domain does: an "send as" account in Gmail, a form-to-email
plugin, a printer, `mail()` on another host. Replacing the SPF value instead of
appending to it de-authorizes all of them at once, and the symptom appears in
someone else's inbox days later. Append, keep one record, and note who else was
sending before the change.

**Verify, record by record:**

```bash
# DKIM: both selectors are CNAMEs, and each target serves a live RSA key.
for s in brevo1 brevo2; do
  t=$(dig +short CNAME "$s._domainkey.mohamedlabs.com" | head -1)
  k=$(dig +short TXT "$t" | tr -d '"' | grep -c 'k=rsa;p=')
  printf '%-8s target=%s rsa-key-lines=%s\n' "$s" "${t:-MISSING}" "$k"
done
# want: b1./b2.mohamedlabs-com.dkim.brevo.com. and rsa-key-lines=1 for each

# There must be nothing at mail._domainkey — an answer here is a leftover error.
dig +short TXT mail._domainkey.mohamedlabs.com        # want: no output

# DMARC: published, and still only measuring.
dig +short TXT _dmarc.mohamedlabs.com

# SPF: exactly one record, and it names both includes.
dig +short TXT mohamedlabs.com | grep -c 'v=spf1'     # want: 1
dig +short TXT mohamedlabs.com | grep spf1            # want: both includes, then ~all

# The brevo-code TXT Brevo generated for this account. It is a public DNS value,
# but it identifies the account: read it with this command, never paste it here.
dig +short TXT mohamedlabs.com | grep -o 'brevo-code:[a-f0-9]*'

# MX is still Cloudflare Email Routing — why SPF is appended, never replaced.
dig +short MX mohamedlabs.com
```

Then re-run Brevo's domain check: with these records in place it reports SPF,
DKIM and DMARC green, and its ownership check finds the `brevo-code` TXT. What
remains is an observation, not a record — send `make mail-test` to a mailbox you
can read, open the message source, and look for `spf=pass`, `dkim=pass` with
`d=mohamedlabs.com`, `dmarc=pass`, and for the message sitting in the inbox rather
than in spam. That observed header block is the end of this work; a green Brevo
check on its own is not, and neither is the relay's `250`.

## Update

An update is a **green `main` and nothing else**. A commit on `main` whose checks
all pass gets a `deploy-<sha>` tag from CI, and `sijilna-deploy.timer` on this
host deploys the newest such tag within three minutes -- dump, checkout, build,
health gate, rollback on failure. See "The deploy pipeline" below for the whole
flow and for how to deploy by hand, change the cadence, or turn it off.

The manual path still exists and is what to use when the pipeline itself is the
thing being debugged:

```bash
cd /opt/sijilna/app
git fetch --tags
git checkout --detach deploy-49995a8        # a tag, never a branch
sudo docker compose -p sijilna -f deploy/docker-compose.yml up -d --build
```

Migrations and data patches run automatically at container start (`migrate
--force`, then `sijilna:data-patches`), and the installer never runs again because
`storage/installed` survives in the bind-mounted `storage/`. Configuration is deliberately **not** cached, but a
`.env` edit still needs the app container **recreated**, not restarted:

```bash
cd /opt/sijilna/app
sudo docker compose -p sijilna -f deploy/docker-compose.yml \
  up -d --force-recreate --no-deps app
```

`restart app` reuses the environment the container was *created* with and
silently ignores the edit -- the single most confusing thing about this stack,
and the subject of "A `.env` edit does nothing until the app container is
recreated" below.

**Restarting the stack is safe and idempotent.** Every step in `entrypoint.sh`
checks before it acts: it re-applies `storage/` and `bootstrap/cache/`
ownership, skips `storage:link` when the link exists, re-runs
`package:discover`, `migrate --force` and `sijilna:data-patches` (both a no-op
when the schema and recorded patches are current), skips the installer while
`storage/installed` exists, and re-seeds the brand
rows idempotently (`sijilna:brand` rewrites the footer credit and creates every
other row only when it is absent). `restart`, `stop && start`, `up -d` and
`up -d --build` therefore all land in the same state; none of them re-runs
`migrate:fresh`. Rebuilding is only needed when the **image** changes (code,
`composer.lock`, `deploy/docker/*`) — a `.env` edit never needs a rebuild, only
an app-container recreate.

### A `.env` edit does nothing until the app container is recreated

`deploy/docker-compose.yml` gives the `app` service `env_file: .env`. Compose
reads that file **once, at container creation**, and copies every key into the
container's process environment. Process environment outranks the `.env` file
Laravel reads, so the running process keeps the values it was created with:

- `restart app` / `docker compose start app` reuse the environment captured at
  creation. The edit is not seen, and nothing warns you.
- `php artisan config:clear` does not help. There is no config cache to clear
  (this stack deliberately runs uncached), and no artisan command can rewrite a
  process environment. It is not a fix, it is a red herring.
- Only **recreating** the container re-reads the file.
- `deploy.sh` recreates `app` only when the **image** changes, so a stale value
  survives restarts, and every later deploy, for as long as the image does not
  move — while the site answers 200 the whole time.

Measured on this host: `.env` said `MAIL_MAILER=smtp` while the running container
still carried `MAIL_MAILER=log` from its creation minutes earlier;
`config:clear` changed nothing and only a recreate fixed it.

**The rule.** After any edit to `/opt/sijilna/app/.env`, recreate `app` with the
project pinned:

```bash
cd /opt/sijilna/app
sudo docker compose -p sijilna -f deploy/docker-compose.yml \
  up -d --force-recreate --no-deps app
```

`--no-deps` is deliberate: the database and nginx stay untouched, so the cost is
the ~3.6 s of 502 measured for an app recreate, not a stack bounce. `-p` is not
decoration either — see the note on project resolution under "Second instance".

**Prove the running container actually has the new value.** Never trust the
file, and never quote the unfiltered environment: it also carries `APP_KEY` and
the database passwords.

```bash
# 1. what compose injected at creation -- grep the keys you changed, never dump
#    the whole list into a ticket or a chat
sudo docker inspect sijilna-app \
  --format '{{range .Config.Env}}{{println .}}{{end}}' \
  | grep -E '^(MAIL_MAILER|MAIL_HOST)='

# 2. what the framework resolves in the live container, as the FPM user
sudo docker compose -p sijilna -f deploy/docker-compose.yml exec -T app \
  setpriv --reuid=www-data --regid=www-data --clear-groups \
  php artisan tinker --execute="echo config('mail.default'), PHP_EOL;"

# 3. the file itself, for the components that read it directly
sudo docker compose -p sijilna -f deploy/docker-compose.yml exec -T app \
  setpriv --reuid=www-data --regid=www-data --clear-groups \
  php -r 'echo preg_match("/^MAIL_MAILER=(.*)$/m", file_get_contents("/var/www/html/.env"), $m) ? trim($m[1]) : "missing", PHP_EOL;'
```

Step 1 is what the container was created with, step 2 is what the application
sees. If 1 and 2 disagree, the container was not recreated. A repo-side edit to
`deploy/.env.deploy.example` reaches no running instance at all: it is the
template a *new* instance's `.env` is written from, never a live config file.

## The deploy pipeline (green `main` -> tag -> timer)

Deploying is not something a human does any more. A commit is deployable when CI
says so and not before, and the host **pulls**: nothing on GitHub can reach into
this box, so there is no deploy credential in CI and no SSH key on a runner.

```text
  push to main
      |
      | .github/workflows/deploy-tag.yml        GitHub Actions
      |   woken by workflow_run for CI, Linting Tests, Admin | Playwright
      |   Tests and Skills Consistency. Refuses to tag until EVERY check-run
      |   on the commit is completed and green, and no workflow run for the
      |   commit is still in flight. Creates the lightweight tag
      |   deploy-<first 7 characters of the sha>. Idempotent.
      v
  deploy-49995a8          a ref on origin -- that is the entire CI-side effect
      |
      | sijilna-deploy.timer                  this host, every 3 minutes
      v
  /opt/sijilna/deploy.sh
      1  flock     one run at a time; a second run exits, it does not queue
      2  fetch     git fetch --tags, then the newest deploy-* tag reachable
                   from origin/main. Not newer than the state file -> exit 0
                   without writing a log line. That is the 3-minute path.
      3  dirty     tracked local modifications -> stop loudly. Never resets.
      4  dump      mysqldump inside sijilna-db -> /opt/sijilna/backups/.
                   No dump, no deploy: the restore point comes first.
      5  deploy    git checkout --detach <tag>; rebuild only when the image
                   inputs changed; docker compose up -d; then force-recreate
                   `app` and `worker` if their image is not what
                   sijilna-app:latest is, and `web` if the bind-mounted
                   nginx.conf content is not what the container has (a
                   single-file mount pins an inode, so up -d cannot see that --
                   see "The single-file mount trap")
      6  gate      HTTP 200 from http://127.0.0.1:3102/admin/login, 60 probes
                   2 s apart, and all four containers running (db, worker and
                   web healthy -- web via its nginx-only /healthz); then the
                   served nginx.conf must equal the tag's file AND the digest
                   of what nginx parsed (`nginx -T`) must equal a throwaway
                   container's digest of the same mounts, or the deploy fails
                   (a stale nginx answers the same 200) -- fail-closed
      7  either    commit: state file = the tag, runner refreshed, exit 0
         or        rollback: previous ref + previous image, restore the
                   pre-deploy dump if this deploy added migrations or changed data patches, re-verify,
                   one Telegram alert, exit 1
```

### What lives where

| Thing | Path | What it is |
| ----- | ---- | ---------- |
| the tag | `origin`, `deploy-<sha>` | the only thing that makes a commit deployable; nothing else publishes |
| the state file | `/opt/sijilna/deployed-tag` | one line, the tag currently deployed. A run whose target equals it exits in milliseconds |
| the runner | `/opt/sijilna/deploy.sh` | installed copy of `deploy/deploy.sh`, `0750 mohamed:`, refreshed from the checkout after every successful deploy |
| the service | `/etc/systemd/system/sijilna-deploy.service` | `Type=oneshot`, `User=mohamed`, `TimeoutStartSec=1800` |
| the timer | `/etc/systemd/system/sijilna-deploy.timer` | `OnBootSec=3min` + `OnUnitInactiveSec=3min` |
| the lock | `/opt/sijilna/deploy.lock` | `flock -n`; a second run exits instead of queueing |
| the dumps | `/opt/sijilna/backups/sijilna-<utc>-pre-<tag>.sql` | `0600`, last 10 kept, written before anything is touched |
| the log | `/var/log/sijilna-deploy.log` | `0640 mohamed:adm`, size-capped in place, credentials masked |
| the deploy key | `/opt/sijilna/.ssh/sijilna-deploy` | ed25519, registered on the repo as a **read-only** deploy key. Deliberately not in `~/.ssh` |
| the alert | Telegram, credentials from `/opt/homelab/backup.env` | one message per failure; the same reason is suppressed for 30 minutes |

The deploy key is read-only on purpose: it can fetch and it cannot push, so a
compromised host cannot rewrite `main`. It is pinned in the checkout as well as
in the runner, so a plain `git fetch` in `/opt/sijilna/app` works for `mohamed`
without any environment:

```bash
cd /opt/sijilna/app
git config --get core.sshCommand     # ssh -i /opt/sijilna/.ssh/sijilna-deploy ...
```

`deploy.sh` also exports the same thing as `GIT_SSH_COMMAND`, so the key keeps
working even if that config line is lost.

### What the drills on 2026-10-20 measured

| Drill | Result |
| ----- | ------ |
| tag -> timer -> deploy, docs-only tag | 2 s end to end: no rebuild, no container restart, health gate green on probe 1 |
| full rebuild (`FORCE_BUILD=1`, `composer install` re-run) | 366 s and 500 s in two runs, and the site kept answering the whole time: the build happens before anything is replaced |
| `app` container recreate | 3.6 s of 502 at 250 ms probe resolution, no gap above ~1 s; `sijilna-db` and `sijilna-web` untouched |
| forced health-gate failure, deploy of a newer tag | gate fails on probe 3/3; rollback to the previous tag **and** the previous image in 7 s; state file unchanged; exit 1; one Telegram message |
| rollback whose injected failure also breaks the rollback gate | logged as `rollback: the health gate still fails` and alerted; exit 1. It does not pretend to have succeeded |
| re-run with nothing new | exit 0 in 2.5 s, **no log line written**, no dump, no restart (`docker inspect .State.StartedAt` identical before and after) |
| `refresh_runner` | the installed copy is replaced by the checkout's copy, so the next run executes the newer script |
| admin session after all of that | real cookie-jar login: `POST /admin/login` 302 -> `https://.../admin/dashboard` 200, 519 KB dashboard, authenticated `GET /admin/login` bounces to the dashboard |

### Why the runner is an installed copy, not the file in the checkout

The timer runs `/opt/sijilna/deploy.sh`, and that is not laziness. The checkout
is what the script rewrites: after it checks out an older tag, `deploy/deploy.sh`
may not exist at all — every tag published before that file landed is like that,
including `deploy-7e8e64a` and `deploy-49995a8`. A runner that lives inside the
thing it rewrites can be deleted by its own successful run. So the repo copy is
the source of truth, the installed copy is what runs, and `refresh_runner()`
installs the checkout's copy (atomically, only if `bash -n` accepts it) after a
deploy that succeeds. A change to `deploy/deploy.sh` therefore takes effect on
the *next* run.

### Rebuilding: only when it can possibly matter

`docker compose build` is **skipped** when nothing inside the image's build
context changed between the deployed ref and the target tag. That is not an
optimisation for its own sake — measured on this host, a rebuild that has to
re-run `composer install` (because `COPY . .` sits before it in
`deploy/docker/php.Dockerfile`) takes **six to eight minutes** (366 s and 500 s
in two measured runs), while a rebuild with an identical context finishes in
**about three seconds** on the layer cache. A docs-only commit deploy should not
cost that much network work to produce the same bytes.

The classification is conservative by design: paths matching
`NON_IMAGE_GLOBS` in the script (mirroring `.dockerignore`, plus every `*.md`)
are "not an image input", and **everything else counts as changed** (or was built
the same way before). A false "changed" costs a cached rebuild; a false
"unchanged" would leave the old code running. `FORCE_BUILD=1` overrides it
either way.

The two lists are kept in step, and both carry the deploy-only files under
`deploy/`: `deploy/deploy.sh`, `deploy/docker-compose.yml`,
`deploy/docker/nginx.conf`, `deploy/provision-instance.sh`,
`deploy/README.md` and every other `*.md`. Nothing in the image reads them —
`php.Dockerfile` runs `COPY . .`, but no PHP code opens a compose file, the
runner or a provision script — so an ops-only commit (a compose comment, a
provisioner tweak, a docs fix, an nginx.conf-only change) deploys in seconds
instead of costing a `composer install`. `deploy/docker/nginx.conf` is
carved out for exactly that reason: the Dockerfile copies only `php.ini`,
`php-fpm.conf` and `entrypoint.sh` into the image by name, while `nginx.conf`
is bind-mounted into `web` by compose — the reconcile/gate below, not a
rebuild, is what puts a new one in front of the site. `composer.lock` and
`composer.json` are in neither list, ever, and the skip-build branch still
rebuilds when no local `sijilna-app:latest` exists to reuse. When you move a
path between the two lists, move it in **both** the script and `.dockerignore`;
one without the other is worse than neither.

### Rollback, and why it is not a rebuild

Before the forward step the script tags the running image aside:

```bash
docker tag "$(docker inspect -f '{{.Image}}' sijilna-app)" sijilna-app:pre-deploy
```

On failure it checks the previous ref out, points `sijilna-app:latest` back at
`sijilna-app:pre-deploy`, brings the stack up, and only rebuilds if that tag is
gone. A rollback therefore costs seconds, not the six minutes a rebuild would —
which matters, because the moment a rollback runs is the moment the site is
already unhealthy.

If the failed deploy **added migration files or changed data patches**, the
rollback also restores the dump taken before it and restarts `app`, because the
new code has already run `migrate --force` and `sijilna:data-patches`. A dump that will not restore turns the rollback into a loud
failure rather than a silent half-migrated state. The database volume is never
touched by a rollback: `down -v`, `volume prune` and `rm -rf` do not appear in the
script at all.

### Deploy now, without waiting for the timer

```bash
# the same run the timer does, but immediately
sudo systemctl start sijilna-deploy.service
systemctl status sijilna-deploy.service --no-pager       # oneshot, so it blocks

# by hand, with the output in front of you
/opt/sijilna/deploy.sh

# deploy the newest tag again even though the state file already names it --
# the "something is wrong and I want the whole flow re-run" button
/opt/sijilna/deploy.sh --redeploy

# ...and rebuild the image while doing it
FORCE_BUILD=1 /opt/sijilna/deploy.sh --redeploy

# a drill: force the health gate to fail (any URL that is not 200 will do)
HEALTH_URL=http://127.0.0.1:3102/admin/dashboard HEALTH_ATTEMPTS=3 \
  /opt/sijilna/deploy.sh --redeploy

tail -f /var/log/sijilna-deploy.log
journalctl -u sijilna-deploy.service -n 50 --no-pager
```

`/opt/sijilna/app/deploy/deploy.sh` is the *same script* and works too — it
re-executes itself from a private copy first, so it cannot be corrupted by the
`git checkout` it is about to do — but the installed path is the one that cannot
disappear, so prefer it.

### Change the cadence, or turn automation off

```bash
sudo systemctl edit sijilna-deploy.timer      # drop-in, no file to hand-edit
# [Timer]
# OnUnitInactiveSec=10min

sudo systemctl daemon-reload
sudo systemctl restart sijilna-deploy.timer

# stop deploying entirely (nothing is lost; the state file and tags stay)
sudo systemctl stop sijilna-deploy.timer
sudo systemctl disable sijilna-deploy.timer   # and not on the next boot either
```

`OnUnitInactiveSec` rather than `OnCalendar`: the next run starts three minutes
after the previous one *finished*, so a six-minute rebuild or a rollback can
never overlap itself or stack up missed ticks.

### The thing that bites: only tags deploy

**A red commit is undeployable, by design.** The timer deploys tags and nothing
else, so if `main` goes red, the host keeps serving the last green tag and CI
never publishes a new one. That is the whole point — but it has three
consequences worth knowing before they surprise you:

1. **Nothing happens after a red push.** No tag, no deploy, no alert: the deploy
   pipeline never wakes up, so the site is not "broken", it is *unchanged*. Look
   at the Actions tab, not at the server.
2. **A docs-only commit still needs its checks.** A commit that only touches
   `docs/` or `.agents/` still has to pass CI before it gets a tag, because the
   gate is "every check-run on the commit is green", not "every check-run that
   ran was green". (`Skills Consistency` is path-filtered, so for most commits it
   does not run at all — that is why the gate accepts a workflow that never ran,
   but not one that ran and failed.)
3. **You cannot hotfix the server.** Pushing a tag by hand is possible
   (`gh api --method POST repos/.../git/refs -f ref=refs/tags/deploy-<sha> -f
   sha=<sha>`), but it deliberately bypasses the gate. If you need to un-break a
   live demo *now*, deploy the last good tag by hand
   (`git checkout --detach deploy-<sha>` then `up -d`) and let the next green
   commit catch up. Do not move a published `deploy-*` tag: the workflow refuses
   to (`refusing to move a published deploy tag`), and the host's
   `git fetch --tags` would silently keep serving the old commit otherwise.

A tag that fails the health gate behaves the opposite way: it stays the newest
tag, so the timer re-tries it every three minutes and the same alert is
suppressed for 30 minutes between messages. To stop that, either fix forward with
a green commit (whose newer tag wins) or `sudo systemctl stop sijilna-deploy.timer`.

### Two host permissions the pipeline needs, and why

Both are one-time host state, both are deliberate, and both are narrower than the
"sud" they replace.

**`.env` is `mohamed:www-data 0640`.** That is the new-instance value from
`harden_env_file()`, and the live instance may equally keep `600` owned by uid
`33` — the accepted exception; see "The .env mode has two cases".
`docker compose` must interpolate
`deploy/.env` (a symlink to `../.env`) as `mohamed`, and the container's worker
(uid 33) must be able to read the same file — the installer reads it directly with
`file()`. Owner `mohamed`, group `www-data`, mode `0640` satisfies both without
making the file world-readable. `33:33 0600`, which this README used to prescribe,
works for the container and makes `docker compose` fail with
`open /opt/sijilna/app/deploy/.env: permission denied`.

```bash
sudo chown mohamed:www-data /opt/sijilna/app/.env
sudo chmod 640 /opt/sijilna/app/.env
```

**`/opt/homelab/backup.env` is `root:adm 0640`.** The alert reuses the homelab's
Telegram bot rather than introducing a second set of credentials, so `mohamed`
must be able to source that file. `adm` is the log-reading group and `mohamed` is
already in it. This grants no new privilege: `mohamed` has passwordless `sudo` on
this host and could already read the file, or anything else, at any time — and
`root` keeps its access, so `homelab-backup.service` is unaffected.

```bash
sudo chown root:adm /opt/homelab/backup.env
sudo chmod 640 /opt/homelab/backup.env
```

### The containerd image-store trap

`docker compose up -d` on this host does **not** reliably recreate a container
whose image was rebuilt. Docker 29 runs the containerd image store: compose
records the image a container was created from as a *manifest-list* digest, and a
locally built image that was never pushed has no such digest to compare against,
so `up -d` reports `Container sijilna-app Running` while the container is still
executing the previous code — and answering 200, which no health check can tell
apart from a good deploy. Measured here: the container was on image `e83c169`
while `sijilna-app:latest` was `3036801`, and `up -d --dry-run` still said
`Running`.

`deploy.sh` therefore compares `docker inspect -f '{{.Image}}' sijilna-app` with
`docker image inspect -f '{{.Id}}' sijilna-app:latest` and, when they differ,
runs `up -d --force-recreate --no-deps app`. `--no-deps` keeps the database and
nginx out of it, so the price is one `app` restart: **502 for under four seconds**
at 250 ms probe resolution, with no single gap above about one second — that is
`php-fpm` coming back, not `nginx*`, and `sijilna-db` is never restarted at all.

### The single-file mount trap

`deploy/docker-compose.yml` bind-mounts `deploy/docker/nginx.conf` into `web` as a
**single file**, and a single-file bind mount is resolved to the inode that existed
when the container was created. `git checkout` does not rewrite that inode — it
writes a new file and renames it over the path — so a deploy that changes
`nginx.conf` used to change the file on the host and nothing else. Three separate
things hid it, and each one is worth knowing because each one looks like a fix:

* `docker compose up -d` recreates a container only when its **definition**
  changed. The web service definition did not change; the file's content did.
* `docker exec sijilna-web nginx -s reload` re-reads the same stale inode. Measured:
  it did not help.
* the health gate asks for an HTTP 200, and a stale `nginx.conf` answers the same
  200 as a fresh one.

The measured result (2026-10-31, bead `crm-bed`): a tag that added five security
headers deployed, the log said `done in 168s`, the gate was green, and nginx served
none of the headers. `grep -c add_header /etc/nginx/conf.d/default.conf` inside the
container stayed at `2` until someone ran `up -d --force-recreate --no-deps web` by
hand, after which it was `18`.

`deploy.sh` now closes this in two halves, and both are needed:

1. **Reconcile.** `ensure_web_conf_current()` hashes the file in the checkout and
the file the running container has (`docker exec sijilna-web sha256sum …`, computed
inside the container because that is the file nginx parses) and, when they differ,
runs `up -d --force-recreate --no-deps web`. It runs from `deploy_forward()` and
from `rollback()` — a rollback checks the previous tag out, which rewrites the same
bind-mount source, so it needs the same treatment in the other direction. It also
runs a throwaway `nginx -t` on the stack's network before replacing a serving
container, so a typo in `nginx.conf` fails the deploy with the site still up
instead of taking nginx down until the rollback reconciles it back.

2. **Gate.** `assert_web_conf_served()` re-checks after the health gate and, on a
mismatch, rolls back, writes the previous tag to the state file and exits non-zero
through `die()`, which is the existing Telegram alert path. A deploy whose served
configuration is not the checked-out tag can no longer log `done`. The gate also
compares a digest of `nginx -T` from the running `web` container against a
throwaway container given the checkout's conf plus web's
`public`/`storage` mounts on the stack network — what nginx *parsed*, not only
the mounted file (`crm-hlt`) — and fails closed when either digest cannot be
produced. That throwaway runs the image ID the running `web` container was
created from (`docker inspect -f {{.Image}}`), never the floating
`nginx:alpine` tag: the tag can move on a shared host between `web`'s creation
and the gate (a second instance's provisioning pulls it again), and a different
nginx build dumps a different stock `nginx -T`, which would fail a container
that is serving correctly and rollback-loop every timer tick (`crm-8kb`).
If the running image cannot be resolved, the gate fails closed rather than
falling back to the tag. Its honest limit: `nginx -T` re-reads the mounted file, so the parsed
half is sound only because reconcile has already recreated `web` onto the
current inode before the gate runs.

Costs and side effects: two `docker exec`s and no restart when `nginx.conf` did not
change (so the "re-run changes nothing" property holds), and one `web` restart when
it did — the database and the app are excluded by `--no-deps`, and nginx comes back
in well under a second. The parsed half of the gate adds a throwaway `docker run`
(from the running `web` container's image ID) and two `nginx -T` runs (one in
`web`, one in the throwaway) on every deploy; it restarts nothing.

Why not mount the `conf.d` **directory** instead, which would make a reload pick up
new content? Because the image ships exactly one file there (`default.conf`) and a
directory mount would have to be of a new `deploy/docker/conf.d/` subdirectory,
which means moving the source file and updating its references; mounting
`deploy/docker/` itself would feed nginx `php-fpm.conf` as well, since nginx
includes every `*.conf` in that directory. Worse, a directory mount alone is not
sufficient for a deploy anyway: `up -d` still would not reload nginx, so
`deploy.sh` would still have to detect the change and act on it. The content check
is the half that makes either layout correct, so it is the half that ships.

## Reset (destructive — deletes the database)

```bash
cd /opt/sijilna/app
sudo docker compose -f deploy/docker-compose.yml down -v     # -v deletes sijilna-db-data
sudo rm -f storage/installed                                  # unnecessary after `down -v`
# re-enter SIJILNA_ADMIN_EMAIL / SIJILNA_ADMIN_PASSWORD in .env first
sudo docker compose -f deploy/docker-compose.yml up -d --build
```

`down -v` destroys the named volume. There is no undo, and it is not covered by
any backup (see below).

**`storage/installed` is the installer's guard, and deleting it is not a reset.**
The marker is what keeps the installer from running on an instance that is
already installed. Deleting it — or wiping the host's `storage/` directory,
which a `git clean -xfd` will happily do — does **not** re-arm a wipe: the
installer refuses on a database that holds an administrator row, the `app`
container exits 1 and crash-loops, and `nginx` answers 502 until it is fixed.
The instance is down, not destroyed, and the recovery is the opposite of a
reinstall — recreate the marker:

```bash
cd /opt/sijilna/app
touch storage/installed        # only its existence is read; the content is never used
sudo chown 33:33 storage/installed
sudo docker compose -f deploy/docker-compose.yml restart app
```

Never reach for the installer (or its `--discard-existing-data` opt-in) to "fix"
a missing marker on an instance that holds data: that is the wipe the fence
exists to prevent. The reset recipe above is safe only because `down -v` has
already destroyed the database it would rebuild.

## The installer refused to run

This is what a lost marker looks like now. The `app` container starts, finds no
`storage/installed`, asks the installer to build the schema, and the installer
refuses because the database already holds an installed application:

```text
[entrypoint] no storage/installed marker: running the unattended installer to build the schema
[entrypoint] FATAL: the installer refused, so the schema was NOT built and this container exits.
[entrypoint]        It will not wipe a database that already holds an installed
[entrypoint]        application (administrator rows, or installation.completed).
[entrypoint]        Nothing was migrated.
```

Nothing was destroyed and nothing was migrated; the container exits 1,
`restart: unless-stopped` brings it back, and it logs the same block until you
fix it. `docker compose ps` shows `app` restarting and `web` answering 502.

The fix is the marker, never a reinstall. Confirm the database is the one you
mean, then recreate the empty file:

```bash
cd /opt/sijilna/app
sudo docker compose -f deploy/docker-compose.yml exec -T db \
  sh -lc 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" -N -e "select count(*) from users" "$MYSQL_DATABASE"'
touch storage/installed
sudo docker compose -f deploy/docker-compose.yml restart app
```

Only the file's existence is read — the content is never parsed — so an empty
file is the whole contract, and the entrypoint re-chowns `storage/` on the next
start. The same refusal is the honest answer on a fresh checkout whose `.env`
points at a populated database: that is a misconfiguration, not an install.

## Troubleshooting

| Symptom | Cause | Check / fix |
| ------- | ----- | ----------- |
| **502 Bad Gateway** | nginx cannot reach PHP-FPM, or FPM is restarting | `docker compose ps` (is `sijilna-app` up?), then `docker compose logs app`. `fastcgi_pass app:9000` only resolves while the app container is on the same compose network — never copy a container out of this file. |
| **504 Gateway Timeout** | A request exceeded `fastcgi_read_timeout 130s` — usually a PDF or spreadsheet export | `docker compose logs app` for the request that hung; the PHP limit is `max_execution_time = 120` in `php.ini`. Raise both together, or fix the export. |
| **500 on PDF export while the UI is in Arabic** (dashboard report, quote PDF) | mPDF serves the RTL locales and mkdirs `mpdf/` and `mpdf/ttfontdata` under its default `tempDir` `vendor/mpdf/mpdf/tmp`, which `composer install` leaves as `root:root` while FPM runs as uid 33 | The image now creates and chowns it; for a container built before that fix the stopgap is `docker exec -u root sijilna-app sh -lc 'mkdir -p /var/www/html/vendor/mpdf/mpdf/tmp && chown -R 33:33 /var/www/html/vendor/mpdf/mpdf/tmp'`, which is lost on the next recreate. The English branch uses dompdf and is unaffected. |
| **500 on every page** | Empty `APP_KEY`, unwritable `storage/`, or a database error | `docker compose logs app \| head -40`, then `storage/logs/laravel.log` on the host. The entrypoint refuses to boot with an empty `APP_KEY` and says so; permission errors are `chown -R 33:33 storage bootstrap/cache`. |
| **`app` restart-loops, log says `the installer refused, so the schema was NOT built`** | The container started with no `storage/installed` marker over a database that already holds an administrator row, and the installer refuses to run `migrate:fresh` over it. Nothing was migrated; the loop is the fence working | Recreate the marker — it is the recovery, not a reinstall: `cd /opt/sijilna/app && touch storage/installed && sudo docker compose -f deploy/docker-compose.yml restart app`. Check first that the database is the one you mean: `docker compose exec db mysql -u$DB_USERNAME -p -e 'select count(*) from users' $DB_DATABASE`. See "Reset" and "The installer refused to run" |
| **`app` restart-loops, log says `.env: Failed to open stream: Permission denied`** | `.env` is unreadable by uid 33 — the installer reads it with `file()` while Laravel boots from the container environment | `sudo chown mohamed:www-data /opt/sijilna/app/.env; sudo chmod 640` — the container reads it through group `www-data`. See "The .env mode has two cases". |
| **A `.env` edit "took" but the app still uses the old value** (`MAIL_MAILER` still `log`, `APP_URL` still old, a new credential still rejected) | `env_file: .env` is read at container **creation** and becomes process environment, which outranks the `.env` file Laravel reads; `restart` reuses the old environment and `config:clear` cannot fix process env | Recreate the container: `sudo docker compose -p sijilna -f deploy/docker-compose.yml up -d --force-recreate --no-deps app`, then confirm with `docker inspect sijilna-app --format '{{range .Config.Env}}{{println .}}{{end}}' \| grep ^MAIL_MAILER=`. See "A `.env` edit does nothing until the app container is recreated". |
| **Deploy log says `instance-identity key(s) present in the live deployment, refusing to deploy: SIJILNA_… in /opt/sijilna/app/.env`** | A second-instance `.env` (or a stray instance-identity key) reached the live environment. Those keys re-resolve the project, containers, image, volume and port, so `up -d` would stand up an empty stack beside the real one | Comment out / delete the named keys — the live instance is defined by their absence — then `/opt/sijilna/deploy.sh --redeploy`. The refused run changed nothing: it refuses before the fetch, the dump and the checkout. See "Second instance". |
| **Deploy fails with `open /opt/sijilna/app/deploy/.env: permission denied`** | `.env` is `www-data:www-data 0600`, so `docker compose` cannot interpolate it as `mohamed` | `sudo chown mohamed:www-data /opt/sijilna/app/.env; sudo chmod 640`, then `/opt/sijilna/deploy.sh --redeploy` |
| **A deploy "succeeds" but the old code is still running** | `docker compose up -d` did not recreate the container after a rebuild (containerd image store) | `deploy.sh` handles it with an explicit `--force-recreate app`; if you see it after a manual `up -d`, compare `docker inspect -f '{{.Image}}' sijilna-app` with `docker image inspect -f '{{.Id}}' sijilna-app:latest` |
| **A deploy "succeeds" but a `deploy/docker/nginx.conf` change is not served** (headers missing, old `client_max_body_size`, an edit that "did nothing") | A single-file bind mount pins the inode the container was created with, and `git checkout` replaces the file rather than writing it; `up -d` sees no service change and `nginx -s reload` re-reads the stale inode | `deploy.sh` now reconciles and gates on this. By hand: `sha256sum /opt/sijilna/app/deploy/docker/nginx.conf; docker exec sijilna-web sha256sum /etc/nginx/conf.d/default.conf`, then `sudo docker compose -p sijilna -f deploy/docker-compose.yml up -d --force-recreate --no-deps web`. See "The single-file mount trap". |
| **Deploy log says `webconf: GATE FAILED - checkout has …, sijilna-web serves …`** | The tag's `nginx.conf` is not what the running `web` container has, even after the reconcile step — typically the container could not be recreated, or the mount source is not what compose mounts | The rollback has already run and the state file still names the previous tag. Check `docker compose -p sijilna -f deploy/docker-compose.yml ps`, `docker compose … logs web`, and that `deploy/docker-compose.yml` still mounts `./docker/nginx.conf` at `/etc/nginx/conf.d/default.conf`. Nothing was recorded as deployed. |
| **Deploy log says `webconf: nginx -t REJECTED deploy/docker/nginx.conf: …`** | The tag's nginx config does not parse, and the check caught it BEFORE the serving container was replaced | Fix the config and tag again. The site was not touched: `nginx -t` runs in a throwaway `nginx:alpine` on the stack network, and the deploy fails without recreating `web`. |
| **Mixed content / forms post to `http://`** | `APP_FORCE_HTTPS` missing | The tunnel forwards plain HTTP, so Laravel must be told. Set `APP_FORCE_HTTPS=true` in `.env`, then **recreate** `app` (`up -d --force-recreate --no-deps app`, see "A `.env` edit does nothing until the app container is recreated") — a `restart` keeps the old value. |
| **Login works on `127.0.0.1:3102`, not through the tunnel** | Cookies/URLs bound to the wrong host | `APP_URL=https://crm.mohamedlabs.com`, `SESSION_COOKIE=sijilna_session`, and `APP_FORCE_HTTPS=true`; then recreate `app`, not merely restart it. |
| **`db` container healthy, app loops "no TCP connection"** | `DB_HOST` is not `db` (a leftover `127.0.0.1` from a dev `.env`) or the password changed after MySQL first initialised | `DB_HOST=db`, `DB_PORT=3306`. `MYSQL_PASSWORD`/`MYSQL_ROOT_PASSWORD` are only applied when the data directory is empty — changing them later needs the reset above. |
| **`/var/www/html/.env` is a directory** | `up` ran before `../.env` existed; Docker created a directory as the mount target | `docker compose down`, `sudo rm -rf .env` (only if it is the empty directory Docker made), recreate the file, `up -d`. |
| **403/404 on `/storage/...`** | Uploaded file not visible to nginx | `nginx.conf` maps `/storage/` to `/var/www/html/storage/app/public/`; confirm the upload landed there with `ls storage/app/public`. |
| **Assets 404** | Generated bundles missing from the shared `sijilna-public` volume | Check `docker compose logs app \| grep 'refreshed in the shared web volume'`; rebuild and recreate with `sudo docker compose -f deploy/docker-compose.yml up -d --build`. Local checkouts rebuild with `make assets`. |

## Memory budget

The host is 4 GB and must keep roughly 2.4 GB free. Nothing in this stack may
claim memory it does not need:

| Component | Cap |
| --------- | --- |
| MySQL 8.4 | `--innodb-buffer-pool-size=128M`, `--innodb-log-buffer-size=16M`, `--max-connections=60` → roughly 350–400 MB resident |
| PHP-FPM | `pm.max_children = 4` × `memory_limit = 256M` = a 1 GB worst case, typically 60–100 MB per worker |
| queue worker (`worker`) | one PHP process, `--memory=192`, typically 30–60 MB resident |
| nginx | a few MB |
| OPcache | 128 MB shared once by all workers, not per worker |

The first real deploy measured the whole stack at roughly **470 MB RSS** across
the three request-serving containers, leaving about **1.9 GB available** on the
4 GB host — the caps above are sized so that stays true. The worker adds its own
process on top of that; it is capped at 192 MB and idles at a fraction of it.

If the box starts swapping, lower `pm.max_children` in `php-fpm.conf` to 3
before touching MySQL's buffer pool: a slow CRM is better than an OOM kill.

### Optional per-client container memory limits

The caps above are sizing guidance, not kernel limits: by default no container
in this stack has a hard memory cap. A per-client instance can set one as
configuration — `SIJILNA_DB_MEMORY_LIMIT`, `SIJILNA_APP_MEMORY_LIMIT`,
`SIJILNA_WORKER_MEMORY_LIMIT` and `SIJILNA_WEB_MEMORY_LIMIT` in its `.env`
(each a docker size such as `512m` or `1g`; unset means unbounded, exactly as
before). `deploy/docker-compose.yml` interpolates them as `mem_limit` with a
default of `0`, which renders no limit, so an `.env` that sets none resolves
identically to the historical stack. `deploy/provision-instance.sh` validates
the values, records the ones that are set in the instance `.env`, and refuses
a re-run that asks for a different set than the `.env` already records —
change them deliberately in the `.env` and recreate the affected service.

The development stack has the same option for its MySQL container:
`SIJILNA_DB_MEMORY_LIMIT` in `scripts/provision-dev.sh`, applied as
`docker run --memory` when the container is created. On a reuse run a
requested limit that differs from the running container's warns (with the
container's real limit from `docker inspect`) instead of silently pretending;
recreating the container on the same named volume is what changes it.

A limit is a ceiling the kernel enforces per container, not a reservation:
under load a container that reaches it is OOM-killed rather than borrowing a
neighbour's headroom, which is the point — one busy client instance cannot
starve the others on a small host.

## Backups

The `sijilna-db-data` volume is never copied: a Docker named volume lives under
`/var/lib/docker/volumes/sijilna-db-data/_data`, and copying a live InnoDB
directory is not a backup — it is the exact mistake the homelab backup script was
written to replace.

Since 2026-10-20 the host's nightly restic run covers this deployment
(`/opt/homelab/homelab-backup.sh`, `homelab-backup.timer`, 03:00):

| What | Where it lands in the snapshot |
| ---- | ---- |
| the whole `/opt/sijilna` tree, **including `.env`** | `/var/lib/homelab-staging/sijilna/` |
| a logical dump of **every** database the instance holds, one `<database>.sql` each, with a `<database>.manifest` beside it | `/var/lib/homelab-staging/sijilna-databases/` |

The dumps are staged by `deploy/backup-databases.sh`, which the homelab
script calls as the first step of its existing run — this extends the
pre-existing restic set, it is not a second backup job:

```bash
# in /opt/homelab/homelab-backup.sh, before the restic invocation:
bash /opt/sijilna/app/deploy/backup-databases.sh
# (add /var/lib/homelab-staging/sijilna-databases to the paths it snapshots)
```

The script discovers every non-system schema in `sijilna-db` (`SHOW DATABASES`
minus the MySQL system schemas), so a database added beside the first is backed
up the same night with no edit anywhere — whichever topology a second client
instance later gets, this covers every database *in this container*. Each dump
is taken *inside* `sijilna-db` with `mysqldump --single-transaction --quick
--routines --triggers --events --set-gtid-purged=OFF --databases`: a consistent
InnoDB snapshot with no table locks, streaming rather than buffering, keeping
the objects a plain data dump drops, and naming the schema so an import needs
no `CREATE DATABASE`. The credentials come from the container's own environment
through `MYSQL_PWD`, so they never appear in argv or in the log. Each dump is
validated before it is staged (non-empty, `-- Dump completed` trailer) and
promoted atomically at mode `0600` beside a manifest carrying its sha256, byte
size, table count and the row counts of the tables that matter — the numbers a
restore must reproduce. Run `bash deploy/backup-databases.sh --list` on the
host to see what tonight's run would dump, without dumping.

A backup that did not happen is **loud now**: if `sijilna-db` is stopped at
03:00, discovery finds no database, or any one dump fails, the staging script
exits non-zero and the restic run fails and alerts, rather than snapshotting a
tree whose SQL is missing or stale. One database failing does not stop the
others being staged, but the run still fails and the staged set must be treated
as incomplete until a clean run replaces it.

`.env` is in the snapshot on purpose: `APP_KEY` is what decrypts the encrypted
columns in the restored database, so a restore without it yields a site that runs
and shows garbage. The corollary is worth stating plainly — whoever holds the
restic repository, or the 03:30 laptop copy of it, holds the database dump and
the key together.

```bash
# restore (fresh target, never over the live tree)
sudo restic restore latest --target /var/tmp/restore
sudo cp -a /var/tmp/restore/var/lib/homelab-staging/sijilna/app/. /opt/sijilna/app/
# then, against a FRESH volume, import each dump and start the stack
for sql in /var/tmp/restore/var/lib/homelab-staging/sijilna-databases/*.sql; do
  sudo docker exec -i sijilna-db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root' < "$sql"
done
```

### Prove the restore before you need it

`deploy/restore-rehearsal-volume.sh` rehearses exactly that, without touching
the live stack: it verifies each staged dump against its manifest's sha256,
starts a throwaway MySQL on its own scratch volume (no published port, names
that must contain `rehearsal` and must not equal the live container or
volume), imports every dump, and compares the table count and tracked row
counts with the manifest. The scratch container and volume are removed
afterwards (`--keep` leaves them for inspection).

```bash
# on the homelab, against last night's staged set:
bash /opt/sijilna/app/deploy/restore-rehearsal-volume.sh
# -> rehearsal: OK databases=sijilna ... tables+rows match manifests
```

Expected duration: about 11 seconds end to end at the dataset size rehearsed
when this was written (scratch MySQL ready in 8.5 s, import and counts 2.2 s
for two databases, 63 tables) — budget a few minutes on the homelab, and
re-measure there with the timings the script prints. If any staged dump's sha256
disagrees with its manifest, or any count does not reproduce, the rehearsal
exits non-zero — treat that night's snapshot as unproven until a clean staging
run and rehearsal pass. (A manifest dumped while the instance was writing is
marked `counts_stable=no`; its counts may legitimately disagree.)

## Working inside the stack

```bash
# shell in the app container
sudo docker compose -f deploy/docker-compose.yml exec app sh

# artisan as the FPM user (the entrypoint runs it this way so file ownership
# stays consistent)
sudo docker compose -f deploy/docker-compose.yml exec app \
  setpriv --reuid=www-data --regid=www-data --clear-groups php artisan about

# follow the app log the container writes
tail -f storage/logs/laravel.log

# rebuild only the image after a code change
sudo docker compose -f deploy/docker-compose.yml up -d --build app
```
