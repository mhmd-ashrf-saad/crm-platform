<!-- Context: operations/provisioning.md | Priority: high | Version: 1.2 | Updated: 2026-12-03 -->

# Provisioning

Two scripts do all setup: `scripts/provision-dev.sh` (headless) and
`scripts/create-admin.php` (admin account). Neither invents a credential.

## `scripts/provision-dev.sh`

```bash
bash scripts/provision-dev.sh                 # http://127.0.0.1:8000
bash scripts/provision-dev.sh --port 8001
bash scripts/provision-dev.sh --check-env     # dry run, writes nothing
bash scripts/provision-dev.sh --reinstall --discard-existing-data   # DESTRUCTIVE: erases and rebuilds
```

`--reinstall` alone is **refused** before any step runs: the installer will not
run `migrate:fresh` over a database that already holds an installed application,
so the wipe needs its own explicit opt-in, `--discard-existing-data` (which is
forwarded to `sijilna:install`). A merely missing `storage/installed` marker is
not a reinstall — recreate it with `touch storage/installed`; only its existence
is ever read.

Steps, in order: prerequisite check → `.env` → MySQL container/volume →
`composer install` → `APP_KEY` if empty → unattended schema install → admin
account → detached dev server.

Guards an agent must know:

- **Fresh install requires `SIJILNA_ADMIN_EMAIL` and `SIJILNA_ADMIN_PASSWORD`.**
  Neither has a default; a fresh install without them fails before writing
  anything. There is no credential literal in the repository, by design.
- **The reuse path never rewrites `.env`.** If `.env` and the container both
  exist, `.env` is left byte-for-byte untouched and disagreements between
  `DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME` and the container are printed
  as warnings.
- **`APP_KEY` is not regenerated** on an existing install (that would
  invalidate encrypted data and all sessions).
- **The installer is skipped** whenever `storage/installed` exists, and refuses
  on its own when the database already holds an installed application, so
  re-running provisioning cannot reset a live admin password. Deleting the
  marker re-arms a refusal, not a wipe: `--reinstall` alone stops with the
  recovery command, and the container's entrypoint does the same.
- **MySQL is published on loopback only** (`-p 127.0.0.1:$SIJILNA_DB_HOST_PORT:3306`),
  never on `0.0.0.0`, so a provisioned instance is not exposed to the LAN.

## The interactive installer is bypassed

`php artisan sijilna:install` cannot be driven unattended: its
`Laravel\Prompts` TUI pre-fills defaults and never receives EOF, so a scripted
call blocks forever. Provisioning uses the known-good two-step path:

```bash
php artisan sijilna:install --skip-env-check --skip-admin-creation --no-interaction
SIJILNA_ADMIN_EMAIL='admin@client.test' SIJILNA_ADMIN_PASSWORD='<chosen>' \
  php scripts/create-admin.php
```

`scripts/create-admin.php` reproduces the installer's admin step (`users` row
with `role_id=1, status=1`, bcrypt cost 10; the `storage/installed` marker; the
`core_config` row `installation.completed=1`). It **updates** an existing
account instead of inserting a second one, takes both values from the
environment, requires both, and exits 1 without writing when either is missing.
`SIJILNA_ADMIN_NAME` is the only optional one.

## The installer rotates `APP_KEY`

`sijilna:install` runs `key:generate` itself, silently overwriting the key
written one step earlier. On a fresh install that is harmless. With
`--discard-existing-data` it also wipes the database. On an instance that holds
data, key rotation makes encrypted values undecryptable and logs every user out.
Never run the installer against a client instance with data.

## A second client install

One client, one directory, one `.env`, one database, one container, one volume,
one port. Run the provisioning script with `SIJILNA_APP_PORT`,
`SIJILNA_DB_CONTAINER`, `SIJILNA_DB_VOLUME`, `SIJILNA_DB_HOST_PORT`,
`SIJILNA_DB_NAME`, `SIJILNA_DB_USER` and the three `SIJILNA_ADMIN_*` values set; see
`scripts/README.md` for the full recipe. On the create path the script also
writes `SESSION_COOKIE` derived from the database name, because browsers scope
cookies by host and ignore the port — without it two installs on `127.0.0.1`
evict each other's login.

## The deploy template's defaults

`deploy/.env.deploy.example` ships `APP_LOCALE=ar`, `APP_CURRENCY=EGP` and
`APP_TIMEZONE=Africa/Cairo`: the product's admin, PDFs, emails and sales kit are
Arabic, and its market is Egypt. `deploy/provision-instance.sh` copies the
template and re-states none of the three, so a second instance inherits them;
change any of them in `.env` **before the first boot** if the client is elsewhere.

**A live instance is not migrated.** Stored amounts carry no currency of their
own, so switching the base currency on a running install reinterprets every
product price and quote total without converting any of them. That is a data
migration — rewriting the numbers at a documented rate, with the old base on the
record — not a config edit. `APP_TIMEZONE` shares that stance for a different
reason: naive datetimes are re-read in the new zone, so every stored timestamp
changes meaning (`crm-5pc`). `APP_LOCALE` carries no constraint; it selects UI
strings only.

## Related

- Full runbook and all `SIJILNA_*` variables → `scripts/README.md`
- The timezone as one value across templates, CI and the layouts → [app-timezone.md](app-timezone.md)
- Database names and reset → [database.md](database.md)
