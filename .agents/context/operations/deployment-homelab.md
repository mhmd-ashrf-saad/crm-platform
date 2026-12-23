<!-- Context: operations/deployment-homelab.md | Priority: high | Version: 1.5 | Updated: 2026-12-04 -->

# Homelab Deployment

The one instance that is neither this checkout nor a client machine: a demo
deployment of Sijilna on the user's homelab, public at `https://crm.mohamedlabs.com`.
Verified live on 2026-10-20 from commit `7e8e64af`. Runbook: `deploy/README.md`
(canonical detail, kept in the repo).

## Where it runs

| What | Value |
| ---- | ----- |
| Host | the homelab desktop (WSL2 Ubuntu, RAM capped at 4 GB), reached as `ssh homelab` |
| Checkout | `/opt/sijilna/app`, `main`, commit `7e8e64af` |
| Stack file | `/opt/sijilna/app/deploy/docker-compose.yml`, compose project `sijilna` |
| Env file | `/opt/sijilna/app/.env`, readable by uid 33 — `mohamed:www-data 640` as measured 2026-11-30; `deploy/.env` is a symlink. A new instance is `640` deploy-user:33; this one may keep `600` uid 33 (D34) |
| Database volume | named volume `sijilna-db-data` — never a bind mount to `storage/` |

This is a *different machine* from the one this checkout lives on. Nothing here
runs `php artisan serve`: the app runs only inside containers, and every command
against it goes through `docker compose -f /opt/sijilna/app/deploy/docker-compose.yml`.

## Containers and the single published port

| Container | Image | Port |
| --------- | ----- | ---- |
| `sijilna-web` | `nginx:alpine` | **`127.0.0.1:3102:80`** — the only published port |
| `sijilna-app` | `sijilna-app:latest`, built from `deploy/docker/php.Dockerfile` (PHP-FPM 8.3) | none (`expose: 9000` on the compose network) |
| `sijilna-db` | `mysql:8.4` | **none** — reachable only as `db:3306` |
| `sijilna-worker` | same image as `app`, `entrypoint: ['php']` (see below) | none |

`sijilna-web` is bound to **loopback only**. `0.0.0.0:3102` would put a
customer-tracked CRM on the whole LAN; that is a hard rule on this host. `app`,
`db` and `worker` publish nothing, and `DB_HOST=db` is the compose service name:
a leftover `127.0.0.1` from a development `.env` is the most common cause of an
app container looping on "no TCP connection".

## Public ingress

Zone and tunnel belong to the vault, not this repo: tunnel `homelab-demos`
(UUID `9de8ce79-ea20-4cb0-9720-ee5d54272a46`), remotely managed. Two pieces were
added and nothing else was touched:

- an ingress rule **above the catch-all**: `crm.mohamedlabs.com` →
  `http://localhost:3102` (config version 2); `demo1.mohamedlabs.com` still answers 200.
- a proxied **CNAME** `crm` → `9de8ce79-ea20-4cb0-9720-ee5d54272a46.cfargotunnel.com`
  in zone `mohamedlabs.com`.

The tunnel forwards **plain HTTP**, so nginx never terminates TLS and Laravel
would emit `http://` asset URLs the browser blocks as mixed content — what
`APP_FORCE_HTTPS=true` exists for. Zone-level `Always Use HTTPS` and
`min_tls_version` stay unset because changing them affects `demo1` too.

## Install and boot sequence

`deploy/docker/entrypoint.sh` runs on every start, in order: require a non-empty
`APP_KEY` → `chown -R 33:33 storage bootstrap/cache` → wait for MySQL TCP
(60 × 2 s) → `package:discover` → `storage:link` if missing → `migrate --force`
→ `sijilna:data-patches` → install only if `storage/installed` is absent → `sijilna:brand` → `exec php-fpm`. Artisan always runs as `www-data` via `setpriv`, so what it writes is owned by the FPM user.

**`storage/installed` is the idempotency marker.** It lives in the bind-mounted
`storage/`, so it survives image rebuilds; while it exists the installer — whose
internal step is `migrate:fresh` — never runs again. On that install path the
command itself runs `sijilna:data-patches` after `migrate:fresh` before seeders.
It is not a kill-switch any more: deleting that one file (or wiping the host's
`storage/`, which `git clean -xfd` will do) makes the next start ask the installer
to build the schema, the installer **refuses** on a populated database, and the
container exits 1 and crash-loops with the recovery in its log (`touch
storage/installed`) — the instance is down, not wiped. Every step checks before
acting, so `restart`, `up -d` and `up -d --build` are safe repeats.

The install itself uses the same two-step path as
[provisioning.md](provisioning.md): unattended
`sijilna:install --skip-env-check --skip-admin-creation --no-interaction`,
then `scripts/create-admin.php` from `SIJILNA_ADMIN_EMAIL` /
`SIJILNA_ADMIN_PASSWORD`. Result on 2026-10-20: 61 tables, 1 administrator row,
`storage/installed` present, `core_config installation.completed=1`.

## Runtime limits and failures

Memory ceilings, the `.env` restart-loop and the Arabic-locale PDF export:
[deployment-homelab-runtime.md](deployment-homelab-runtime.md).

## Deploying

Pushing to `main` deploys, and nothing else does: four CI workflows must pass,
`.github/workflows/deploy-tag.yml` publishes `deploy-<sha>`, then the host's
`sijilna-deploy.timer` runs `/opt/sijilna/deploy.sh` every 3 minutes — dump, tag
checkout, rebuild only when the build inputs changed, health-gate `/admin/login`,
and on failure roll back (previous tag, `sijilna-app:pre-deploy`, pre-deploy dump
when migrations were added). A red `main` produces no tag, so an undeployed
commit is the pipeline working. Runbook and drills: `deploy/README.md`; state
`/opt/sijilna/deployed-tag`, log `/var/log/sijilna-deploy.log`. A transient
`HTTP/2 429` from `codeload.github.com` fails a shard's `composer install` and
reads like a code failure: `gh run rerun <run-id> --failed`.

Recreating `app` 502s the site until nginx re-resolves the new IP — see
[../errors/nginx-caches-upstream-ip.md](../errors/nginx-caches-upstream-ip.md).

## Health endpoint and error tracking

Since `deploy-2e6f411` (2026-11-30) `/up` is a dependency check, not a boot test:
`App\Listeners\CheckDependencies` throws when the database cannot answer a
statement, or the queue backend its driver names is unreachable. Probe it as uid
33 — a root-run probe leaves root-owned cache directories (see
[../errors/artisan-as-root-breaks-storage.md](../errors/artisan-as-root-breaks-storage.md)).

Since `crm-en5` (2026-12-01) it answers JSON: `200 {"status":"up"}` or `500
{"status":"down"}`, adding `version` **only** to a probe whose peer is loopback
or private (RFC1918, IPv6 `fc00::/7`) **and** which carries no `X-Forwarded-For`,
`CF-Connecting-IP`, `X-Real-IP` or `Forwarded` — the peer alone is no gate, since tunnel traffic presents as `127.0.0.1` or
docker-private even though `TrustProxies` now trusts those peers for `request()->ip()`.
nginx's unconditional `X-Forwarded-For` is **load-bearing** for
exactly that reason: narrow it to a client-supplied header and the version is
public. Read the running tag from `/opt/sijilna/deployed-tag`, not a local `/up`.

Sentry is live: DSN in `/opt/sijilna/app/.env` only, `environment` from `APP_ENV`,
`release` `sijilna-crm@<SIJILNA_VERSION>`, trace sampling `0.1` in production,
profiling off; health failures are deliberately not reported (see
[../errors/observability-alert-traps.md](../errors/observability-alert-traps.md)).
**Monitor 11 still polls `/admin/login`, not `/up`**, so a dependency failure is
only visible once a page breaks.

## Queue worker and scheduler

The queue runtime matches the code only after a one-time operator rollout. The
host's live `/opt/sijilna/app/.env` predates `deploy/.env.deploy.example`'s
`QUEUE_CONNECTION=database` and is gitignored, so neither `deploy.sh` nor a
re-run of `deploy/provision-instance.sh` rewrites it: until the rollout below,
production stays on `sync` — every dispatch runs inline and `worker` idles. New
instances provisioned from the current template get `database` from the start.
`worker` is part of the runtime either way: uid 33, `entrypoint: ['php']`,
`queue:work database`, healthcheck on `/proc/1/cmdline`, full definition in
`deploy/docker-compose.yml`.

**Rollout (operator step, not yet performed as of 2026-12-23):**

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

`up -d` alone keeps the old environment because compose reads `.env` only at
container creation, and the recreated `app` gets a new IP that nginx only
re-resolves after a reload (see "Recreating containers and running commands by
hand" below). Confirm with `docker inspect sijilna-app --format '{{range
.Config.Env}}{{println .}}{{end}}' | grep ^QUEUE_CONNECTION=` and with
`config('queue.default')` read as uid 33; both should say `database`. Canonical
steps: `deploy/README.md` → "Rolling an existing instance onto the database
queue".

Once on `database`, non-mail queued work — data-transfer imports, Google Contact
exports and WhatsApp replies — runs on that queue; outbound mail is sent
synchronously, so a dead worker delays those jobs but not mail. A failed job
writes one payload-free `ERROR` line (`Queued job failed.`) via
`App\Listeners\ReportFailedQueueJob`, keeps its row in `failed_jobs`, and is
listed with `php artisan sijilna:queue-failed` (exit 1 while any exist) or
`queue:failed`; that log line is deliberate and not a Sentry event
(../errors/observability-alert-traps.md). `/up` checks the queue *backend*, not
the worker; a dead worker is caught by its own healthcheck and the deploy health
gate (it is in `deploy.sh`'s `CONTAINERS`), never by `/up`.

The scheduler is a **system** systemd unit pair,
`/etc/systemd/system/sijilna-schedule.{service,timer}` (templates in
`scripts/systemd/`), ticking every minute via `OnBootSec` + `OnUnitActiveSec` and
running `schedule:run` in `app` as www-data via `setpriv`. System, not user:
`Linger=no` stops a user unit silently. One mechanism only — no cron line beside it.

Three properties that read as bugs and are not. This host still runs
`APP_TIMEZONE=Asia/Kolkata`, firing `campaign:process` at **20:30 Egypt time**:
the template ships `Africa/Cairo`, but only to new instances, so this one needs
its `.env` changed and both containers recreated (`crm-5pc`). `LOG_LEVEL=warning`
hides a scheduled job's INFO line along with the scheduler's discarded `stdout`,
so prove a run by exit code and state. `systemctl reboot` **inside the WSL2 guest
stops the distro**, and production stays down until someone starts it from Windows.

## Verified state expires within one deploy tick

Anything measured more than three minutes ago may describe a different commit: the
timer applies any newly published tag and recreates `app` and `worker`. Record
`cat /opt/sijilna/deployed-tag` beside every claim and re-verify after it changes —
pages, the quote PDF, the admin login and the dashboard stats endpoints can all
have moved underneath an earlier report. A failed build is safe: `deploy.sh`
builds before it recreates anything, so the stack is untouched, one Telegram
alert is sent, the state file does not advance and the next tick retries.

## Recreating containers and running commands by hand

- `up -d app worker` does **not** recreate a container whose image and config are
  unchanged, so an `.env` edit silently keeps the old environment. Use
  `up -d --force-recreate app worker`, then `docker exec sijilna-web nginx -s
  reload` so nginx re-resolves the new app IP
  ([../errors/nginx-caches-upstream-ip.md](../errors/nginx-caches-upstream-ip.md)).
- `php artisan tinker` fails as uid 33 with `Writing to directory
  /var/www/.config/psysh is not allowed`; pass
  `XDG_CONFIG_HOME=/var/www/html/storage/app/.psysh-config` (remove it afterwards)
  or pipe a bootstrap script to `php` over stdin.
- Outbound mail is sent synchronously and a failed send logs at ERROR before
  re-throwing. `campaign:process` then exits non-zero so its `sentryMonitor()`
  sees the failure; workflow mail actions catch after the log; creating a user
  catches, reports and still returns success. A dead relay is therefore loud in
  the log, and a failed campaign run is loud in the scheduler check; see
  [../errors/brevo-smtp-unauthorized-ip.md](../errors/brevo-smtp-unauthorized-ip.md).

## Open risks

1. **Backups now cover this deployment, with two caveats.** The nightly restic
   run stages `/opt/sijilna` *and* a `mysqldump` of the `sijilna` database
   (`/var/lib/homelab-staging/sijilna/` and `…/sijilna-mysql.sql`), so the earlier
   gap is closed. Caveats: a night on which `sijilna-db` was stopped has no SQL in
   its snapshot, and the snapshot holds `.env` (with `APP_KEY`) next to the dump,
   so a copy of the restic repo — including the 03:30 laptop copy — is both the
   data and the key; treat a leak as a credential compromise.
2. **Monitored since 2026-10-20.** Uptime Kuma (container `uptime-kuma`,
   `127.0.0.1:3001`) has monitor **11 `Sijilna CRM`** — HTTP GET on
   `https://crm.mohamedlabs.com/admin/login`, accepted `200-299`, interval 60 s,
   `maxretries = 0` like every other monitor here, bound to the Telegram
   notification (id 1). There is no status page. `maxretries` is what swallowed
   the 2m16s nginx 502 on 2026-12-01.
3. **The administrator password is a demo credential** on a public login page.
   Rotate it before the instance is described to anyone as a real CRM.

## Related

- Resource ceilings and the runtime failures they explain → [deployment-homelab-runtime.md](deployment-homelab-runtime.md)
- Canonical runbook, troubleshooting table, reset → `deploy/README.md`
- Installer/admin step → [provisioning.md](provisioning.md)
- Local runtime (dev server, local MySQL, NTFS caveats) → [environment-and-deployment.md](environment-and-deployment.md)
- Backup/restore reality → [database.md](database.md)
- Tunnel, domain and host itself → Obsidian vault: `Servers/Cloudflare Tunnel.md`, `Servers/mohamedlabs.com.md`, `Servers/Desktop Homelab.md`
