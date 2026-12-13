<!-- Context: operations/deployment-homelab.md | Priority: high | Version: 1.3 | Updated: 2026-12-01 -->

# Homelab Deployment

The one instance that is neither this checkout nor a client machine: a demo
deployment of Sijilna on the user's homelab, public at
`https://crm.mohamedlabs.com`. Verified live on 2026-10-20 from commit
`7e8e64af`. Runbook: `deploy/README.md` (canonical detail, kept in the repo).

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
→ install only if `storage/installed` is absent → `sijilna:brand` → `exec
php-fpm`. Artisan always runs as `www-data` via `setpriv`, so what it writes is
owned by the FPM user.

**`storage/installed` is the idempotency marker.** It lives in the bind-mounted
`storage/`, so it survives image rebuilds; while it exists the installer — whose
internal step is `migrate:fresh` — never runs again. It is not a kill-switch any
more: deleting that one file (or wiping the host's `storage/`, which `git clean
-xfd` will do) makes the next start ask the installer to build the schema, the
installer **refuses** on a populated database, and the container exits 1 and
crash-loops with the recovery in its log (`touch storage/installed`) — the
instance is down, not wiped. Every step checks before acting, so `restart`,
`up -d` and `up -d --build` are safe repeats.

The install itself uses the same two-step path as
[provisioning.md](provisioning.md): unattended
`krayin-crm:install --skip-env-check --skip-admin-creation --no-interaction`,
then `scripts/create-admin.php` from `KRAYIN_ADMIN_EMAIL` /
`KRAYIN_ADMIN_PASSWORD`. Result on 2026-10-20: 61 tables, 1 administrator row,
`storage/installed` present, `core_config installation.completed=1`.

## First-boot failure that actually happened

The app container **restart-looped** with
`file(/var/www/html/.env): Failed to open stream: Permission denied`: the
installer's `getEnvAtRuntime()` reads `.env` with PHP's `file()`, and the file was
`600` owned by the host user, not uid 33. Laravel booted fine regardless
(`env_file` injects the same keys), so a healthy DB beside a restart-looping app
is this bug, not a database problem, and the read-only mount means the entrypoint
cannot repair it. Fix, host-side and once: `mohamed:www-data 640`, what runs
today (2026-11-30, after drifting to `1000:1000`); `600` uid 33 stays accepted
on this instance (D34), a new one being `640` deploy-user:33 — never `644`, the
file holds `APP_KEY` and the database passwords.

## PDF export failing under the Arabic locale

`APP_LOCALE=ar` and a quote PDF 500'd with `mkdir(): Permission denied` at
`/var/www/html/vendor/mpdf/mpdf/src/Cache.php:47`: `PDFHandler::downloadPDF()`
routes `ar` and `he` to mPDF (English goes to dompdf), whose `tempDir` is
`vendor/mpdf/mpdf/tmp`, built `root:root 0755` by `composer install` while PHP-FPM
runs as uid 33. The image now creates and chowns it; a `docker exec` chown proves
the diagnosis but dies at the next recreate, so only a rebuild holds.
## Memory budget

Three containers measured at roughly **470 MB RSS** together, leaving about
**1.9 GB available** on the 4 GB host. The ceilings that hold it: MySQL
`--innodb-buffer-pool-size=128M --innodb-log-buffer-size=16M
--max-connections=60` (~350–400 MB), PHP-FPM `pm.max_children = 4` ×
`memory_limit = 256M` (1 GB worst case, 60–100 MB typical), nginx a few MB,
OPcache 128 MB shared once, and one more PHP process for the `worker`. If the box
swaps, lower `pm.max_children` to 3 before touching the buffer pool.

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
`release` `sijilna-crm@<KRAYIN_VERSION>`, trace sampling `0.1` in production,
profiling off; health failures are deliberately not reported (see
[../errors/observability-alert-traps.md](../errors/observability-alert-traps.md)).
**Monitor 11 still polls `/admin/login`, not `/up`**, so a dependency failure is
only visible once a page breaks.

## Queue worker and scheduler

`QUEUE_CONNECTION=database` in production, so `worker` is part of the runtime:
uid 33, `entrypoint: ['php']`, `queue:work database`, healthcheck on
`/proc/1/cmdline`, full definition in `deploy/docker-compose.yml`. Outbound mail
is queued, so **a dead worker means mail waits silently**. `/up` checks the queue
*backend*, not the worker; a dead worker is caught by its own healthcheck and the
deploy health gate (it is in `deploy.sh`'s `CONTAINERS`), never by `/up`.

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

- Canonical runbook, troubleshooting table, reset → `deploy/README.md`
- Installer/admin step → [provisioning.md](provisioning.md)
- Local runtime (dev server, local MySQL, NTFS caveats) → [environment-and-deployment.md](environment-and-deployment.md)
- Backup/restore reality → [database.md](database.md)
- Tunnel, domain and host itself → Obsidian vault: `Servers/Cloudflare Tunnel.md`, `Servers/mohamedlabs.com.md`, `Servers/Desktop Homelab.md`
