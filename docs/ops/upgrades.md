# Upgrades — what a version bump contains, how long it is down, and how a rollback reaches you

> **Status:** shareable with a client.
> **Companions:** `deploy/README.md` is the operator's runbook and the canonical
> detail — the pipeline, the rollback code, the drills and their measured timings.
> This file does not restate it. What happens when an upgrade is the incident is
> [incident-response.md](incident-response.md) §2.

Applies to an instance the vendor operates. An owner running their own instance
reads `deploy/README.md` instead; the three answers below are the same.

## 1. What a bump contains

One version is one commit on `main` whose checks all passed. A version can carry
three kinds of change, and you cannot get one without the others:

| Change | What it means for your instance |
| --- | --- |
| Code | The application files, replaced whole. Never a patch applied by hand |
| Schema and repeatable data patches, when the release has one | Migrations run by the container's entrypoint at start (`migrate --force`), then `sijilna:data-patches`, before the app answers. Patches are idempotent and recorded in `data_patches`; nothing is run by you, and there is no separate migration step to forget |
| Assets | Built into the container image, so a stylesheet or a translation cannot arrive out of step with the PHP it belongs to |

A release that touches none of the three is deployed as documentation only, in
seconds, with no container restart at all.

**What an upgrade never does:** it never drops the database, never re-runs the
installer (`storage/installed` marks an installed instance and survives the
upgrade), and never rewrites your data. The one operation that can destroy data is
a reset, and that is a separate, guarded, deliberate procedure in
`deploy/README.md` — it is not part of an upgrade.

## 2. How long the instance is down

Measured on the vendor's own instance, 2026-10-20. Downtime is the `app`
container being replaced, and nothing else is touched:

| Operation | Time the site answers 502 |
| --- | --- |
| Documentation-only release | 0 — no rebuild, no restart, gate green on the first probe |
| Rebuilding the image | 0 — the build happens before anything is replaced; the site keeps answering throughout |
| Replacing the `app` container | **3.6 s**, no gap above ~1 s at 250 ms probe resolution. `db` and `web` are untouched |
| Rolling back a failed upgrade | seconds (7 s in the drill), on top of the failed attempt |

The rollback figure is the one that matters, because it runs at the moment the
site is already unhealthy. It is a container swap and, when the failed release
added migrations, a restore of the dump taken before the upgrade — never a
rebuild. A rebuild takes six to eight minutes, which is exactly why rollback does
not use one.

Compare that against a much longer outage that is **not** the upgrade: replacing
the container moves its address, and nginx caches that address until it reloads
(2m16s of 502 on 2026-12-01, now fixed by a reload in the deploy path). If you
ever see minutes rather than seconds, that is a different fault, not a slow
migration.

### If a migration fails partway

Migrations and data patches run at container start under `set -eu`, so a
migration or patch that fails exits the container instead of serving a
half-migrated schema. What follows is
mechanical and needs nothing from you:

1. The health gate never passes, so the deploy fails rather than reporting
   success.
2. The rollback puts the previous tag and the previous image back, so the
   instance answers again on the version it was running before the upgrade.
3. Because the failed release **added migration files or changed data patches**,
   the rollback also
   restores the dump taken before the deploy started — the new code has already
   re-run `migrate --force` and `sijilna:data-patches`, so the schema and any
   patched data have to be put back with the dump, not
   before it.
4. You are notified, once, and the log names what was restored.

A dump that will not restore turns the rollback into a loud failure rather than
a silent half-migrated instance; that is deliberate, because the second case is
the one nobody notices until a screen shows wrong numbers. The database volume
itself is never touched by a rollback: `down -v`, `volume prune` and `rm -rf` do
not appear in the deploy script at all.

The one thing that cannot be undone this way is a migration that succeeded and
corrupted data rather than failing. Nothing in the product detects that, which is
why every deploy writes a dump **before** it touches anything.

## 3. How you prove which version is running, without a login

The version is withheld from **every** request that carries a forwarding header,
and `deploy/docker/nginx.conf` sets `X-Forwarded-For` on every PHP request it
proxies. So through nginx — including a `curl` of `127.0.0.1:3102` — `/up`
answers `{"status":"up"}` and no version. Only `php artisan serve`, with nothing
in front of PHP, reaches the branch that discloses one:

```bash
curl -s http://127.0.0.1:8000/up       # {"status":"up","version":"2.2.7"}  -- no nginx
curl -s http://127.0.0.1:3102/up       # {"status":"up"}  -- nginx added the header
curl -s https://<your-instance>/up     # {"status":"up"}  -- no version
```

The second body is not a defect. The version is withheld from the public side on
purpose: `/up` is reachable through the tunnel, and an unconditional version
string is free reconnaissance for anyone the moment a security advisory lands. A
request that carries a forwarding header (`X-Forwarded-For`, `CF-Connecting-IP`,
`X-Real-IP`, `Forwarded`) never gets the version, even if it arrives on the
loopback socket or from a private address — and that last clause is what the
nginx header is doing, since tunnel traffic arrives from the cloudflared
container and its peer address already looks private. **Narrowing that header to
a client-supplied one publishes the version to the internet.**

What you prove the version from instead:

- `/opt/sijilna/deployed-tag` — written by the deploy only after the health gate
  passes, and reverted when a run rolls back, so it cannot record a version the
  instance is not running.
- `git -C /opt/sijilna/app rev-parse --short HEAD` — the commit that tag checked
  out.
- The newest released heading in `CHANGELOG.md`, which must equal
  `'v'.Core::SIJILNA_VERSION`; `tests/Feature/VersionParityTest.php` enforces it,
  so a heading that drifts fails the suite instead of misleading this reading.

`status` is `up` with HTTP 200, or `down` with HTTP 500. It answers `up` only
when both the database and the queue backend replied; it is a dependency check,
not a "the process is running" check.

## 4. How you learn an upgrade failed or rolled back

You are told, and you do not have to poll anything:

- **One notification per failure**, sent by the deploy run itself, carrying the
  reason. The same reason is suppressed for 30 minutes so a re-trying timer does
  not page you every three minutes.
- **The state file is how the instance proves what it runs.** It is written only
  after the health gate passes and it is reverted if the rollback succeeds, so an
  instance is never recorded as running a version it is not running. The commit
  and the changelog heading in §3 say the same thing from inside the checkout.
- **A failed upgrade that rolls back cleanly leaves you on the previous version,
  fully working.** The rollback re-runs the health gate itself; if that fails it
  says so loudly instead of reporting success.
- **The log has every line the run wrote**, including which tag it targeted, what
  it restored, and why the gate failed.

An upgrade that fails and is re-tried, fails again, and keeps failing is a state
the operator ends by fixing forward or by stopping the timer. Both are one
command, both are in `deploy/README.md`, and neither is something a client does.

## 5. What you may ask for, and what is the operator's

| You | The operator |
| --- | --- |
| When the upgrade window is, from the agreed cadence | Running the deploy, and holding the rollback |
| What a release contains, from the changelog | Diagnosing a failed gate |
| The version now running, by the readings in §3 | The database dump taken before each run |

The cadence and the person who approves the window are filled in per client on
the handover sheet in `docs/client-guide/ar/16-limits-and-provider.md`; they are
not a default here.

## Sources

`deploy/README.md` — the pipeline, the deploy-and-rollback code path and the
2026-10-20 drill table (2 s docs-only, 366 s and 500 s rebuilds while the site
answered, 3.6 s for an `app` recreate, 7 s rollback, one notification per
failure). `deploy/docker/entrypoint.sh` — migrations and data patches at start,
the
`storage/installed` marker. `deploy/deploy.sh` — the health gate, the pre-deploy
dump, the state file. `app/Http/Controllers/HealthController.php` and
`app/Support/Health/LocalProbe.php` — the `/up` body and the rule that withholds
the version. `.agents/context/operations/deployment-homelab.md` — the measured
502 windows.
