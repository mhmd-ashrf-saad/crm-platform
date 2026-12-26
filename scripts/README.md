# Local setup

How this checkout is provisioned, how to run it, and what must change before a client sees an
instance. Assumes Ubuntu-like Linux with PHP, Composer, Docker and Node available.

The scripts referenced below live next to this file in `scripts/`, and they derive the project root
from their own location, so the checkout works from any path on any machine.

## Daily commands: `make`

`make` (or `make help`) is the documented way to operate this checkout. It prints every target with
a one-line description, and the header it prints resolves the live values it is working with — the
port, `APP_ENV`, the live and test database names and the MySQL container:

```bash
make            # the same as: make help
make setup      # bash scripts/provision-dev.sh, for provisioning described below
make serve      # start the dev server (idempotent)
make stop       # stop this checkout's dev server
make status     # server, port owner, health codes, both databases, container
make test       # Pest suite against the test database
make test-db    # create/grant/migrate/patch/seed the test database
make assets     # rebuild every Vite bundle from the pinned lockfiles (npm ci)
make lint       # ./vendor/bin/pint
make e2e-selector-check  # Playwright selector lint against the data-testid contract
make admin      # php scripts/create-admin.php with credentials from the environment
make logs       # tail -f the dev server log
make db-reset   # DESTRUCTIVE: wipe the dev database, rebuild it and recreate the admin (CONFIRM + SIJILNA_ADMIN_* required)
make db-shell   # MySQL shell on the live database as the .env user
make backup     # dump the live database with a manifest, enforcing retention (read-only against the live db)
make backup-verify   # check the newest dump against its manifest
make backup-rehearse # restore the newest dump into a throwaway database, prove it, drop it
```

| Target | What it does |
| ------ | ------------ |
| `help` | Lists the targets (the default target). |
| `setup` | Runs `scripts/provision-dev.sh`, described below. A fresh install still needs `SIJILNA_ADMIN_EMAIL` and `SIJILNA_ADMIN_PASSWORD`. |
| `serve` | Starts `php artisan serve` detached on the app port, logging to `storage/logs/serve.log`. |
| `stop` | Stops the dev server this checkout is running. |
| `restart` | `stop` followed by `serve`. |
| `status` | One screen of state: listener pid, `GET /` and `/admin/login` codes, live database counts, test database table count, container state. |
| `test-db` | Provisions the database `phpunit.xml` pins (via `scripts/prepare-test-db.sh`): create, grant the `.env` user access, migrate, run the data patches and seed, and drop stale parallel worker databases (`{pin}_test_*`) that have no live connection. Idempotent. Run one at a time per MySQL server: it refuses while another lane's parallel workers hold a worker database. |
| `test` | Migrates, runs the data patches and seeds the test database, then runs `php artisan test --compact`. Refuses when the test database is missing or when it would reach the live one. |
| `assets` | Rebuilds every Vite bundle from the tracked lockfiles (`npm ci`, never `npm install`): root `public/build`, Admin, Installer, WebForm and Sijilna/Ui with its four surfaces. |
| `lint` / `lint-check` | Pint formatting / Pint in check-only mode. |
| `php-lint` | Syntax-checks every tracked project PHP file with `php -l` under PHP 8.3 (Docker `php:8.3-cli` when usable, falling back to local PHP with a version warning). |
| `e2e-selector-check` | Runs `scripts/lint-e2e-selectors.mjs` over the Playwright specs and page objects (`tests/`, `pages/`) and scans `visual/` for fixed sleeps too, failing on new class/text/structural selectors, a banned `waitForTimeout(` (rule `fixed-sleep`) or a grown allowlist. |
| `admin` | Runs `scripts/create-admin.php`. Requires `SIJILNA_ADMIN_EMAIL` and `SIJILNA_ADMIN_PASSWORD`; with either missing it prints both names and exits 1. |
| `logs` | `tail -f storage/logs/serve.log`; `LOG=storage/logs/laravel.log` for application errors. |
| `db-reset` | Drops every table in the development database, re-migrates it, runs the data patches, re-seeds it and recreates the administrator from `SIJILNA_ADMIN_EMAIL`/`SIJILNA_ADMIN_PASSWORD`, so it always ends fully installed. Its confirmation must be that database's name (`CONFIRM=sijilna`) and both credentials must be set. See the guards below. |
| `db-shell` | A MySQL shell on the live database as the `.env` user. |
| `backup` | Runs `scripts/backup-db.sh`: a consistent gzipped dump of the live database into `$HOME/backups/crm-platform/` with a sibling manifest (sha256, sizes, database, table and row counts), then enforces retention. Reads the live database; writes only the dump. See [Backups](#backups-dump-verify-rehearse). |
| `backup-verify` | Runs `scripts/backup-db.sh --verify`: re-checks the newest dump's sha256, byte size, gzip integrity, `-- Dump completed` trailer and table count against its manifest. Writes nothing. |
| `backup-rehearse` | Runs `scripts/restore-rehearsal.sh`: verifies the newest dump, restores it into a throwaway `*_rehearsal` database, compares the restored counts with the manifest, proves an administrator signs in, proves the live database did not change, and drops the throwaway database. Never writes to the live database or to `sijilna_test`. |

Nothing in the Makefile is a credential: every password is read from `.env` at run time and handed to
`docker`/`mysql` through the environment (`MYSQL_PWD`), never as a `-p<password>` argument.

### `make serve` is idempotent, and `make stop` does not guess

`make serve` first asks `ss` which process owns the listening socket (`ss -ltnpH`, matched on the
port whatever bind address it is on — `127.0.0.1`, `0.0.0.0`, `::` or a specific interface). If
something is already listening there is no second
server: if the owner's `/proc/<pid>/cwd` is inside this checkout, `serve` reports the pid and exits 0;
if it is not, `serve` refuses and exits 1 without starting anything or killing anything.

`make stop` identifies its own processes the same way — port ownership plus `/proc/<pid>/cwd` — and
adds the `php artisan serve` supervisor, which does not own the socket, by matching its command line
with both ends anchored and any `--host` value. Matching on the port rather than on
`127.0.0.1:<port>` matters: a server started with `--host=0.0.0.0` was invisible to `make stop`, which
printed `nothing to stop` and exited 0 while the server kept running. It never uses
`pkill -f 'php artisan serve'`: that pattern is unanchored,
re-reads the full command line of every process, and kills whatever shell or script merely mentions
that text, including the one running the command. A listener whose working directory is not this
checkout is reported and left alone, and `make stop` on a port that is already free prints
`nothing to stop` and exits 0.

### `make db-reset` refuses more often than it runs

It is the only destructive target. The connection is resolved once, at run time, and then handed to
`artisan` unchanged: `DB_DATABASE`, `DB_HOST`, `DB_PORT` and `DB_CONNECTION` come from the caller's
environment when set — Laravel reads those same variables, so artisan would use them anyway — and
from `.env` otherwise. One resolved set feeds the guards and the wipe, so the guard and the action
cannot disagree about which database is at stake. `APP_ENV` is deliberately read from `.env` alone:
a caller cannot declare a production instance a development one. That does **not** mean a caller's
`APP_ENV` protects anything — setting `APP_ENV=production` in the environment is ignored by the
guard, and an instance whose `.env` says `local` is still wiped. The caller's `APP_ENV=production`
did not save the instance that was wiped while this rule was being tested, which is exactly why a
guard must never be tested against the live database: test it against a scratch database. It refuses
unless all of the following hold:

- `CONFIRM` is exactly the resolved database name — `make db-reset CONFIRM=sijilna` for the default
  instance. Anything else is refused, including the old generic `CONFIRM=reset`, and the refusal names
  the database it would have destroyed together with the exact token to type instead. A confirmation
  that names its target cannot be typed out of habit while testing a guard.
- The resolved name is non-empty.
- `SIJILNA_ADMIN_EMAIL` and `SIJILNA_ADMIN_PASSWORD` are both set; the refusal names the variable that
  is missing. The credentials are required before anything is destroyed, because a permitted reset
  recreates the administrator (below), and an operator with no credentials to give has no database
  they should be firing this target at.
- `APP_ENV` in `.env` is `local`.
- The resolved database is not the test database and not a MySQL system database.
- The resolved host is a loopback address (`127.0.0.1`, `localhost` or `::1`), so a remote host is
  never a target.
- The resolved connection is `mysql` or `mariadb`.
- The MySQL container is running.
- `bootstrap/cache/config.php` does not exist. When it does, artisan reads the database name from the
  cache while the guards read the environment and `.env`, so the two can disagree: with a cache baked
  to database A, `DB_DATABASE=B CONFIRM=B make db-reset` printed `DESTROYING database 'B'` and then
  wiped A. Clear the cache with `php artisan config:clear`.

Only then does it print the database, host, port and container it is about to destroy, and run
`db:wipe`, `migrate`, `sijilna:data-patches`, `db:seed` and finally `scripts/create-admin.php` with the supplied credentials.
Because the same resolved name feeds the guard and the wipe, a
scratch database can be exercised safely, with the guard and the wipe aimed at the same name:

```bash
SIJILNA_ADMIN_EMAIL='admin@client.test' SIJILNA_ADMIN_PASSWORD='<chosen-password>' \
DB_DATABASE=sijilna_scratch CONFIRM=sijilna_scratch make db-reset
```

That wipes and rebuilds exactly that database, which is how this rule is verified without ever
pointing the target at the development database. A permitted reset always ends **fully installed**:
one administrator row for `SIJILNA_ADMIN_EMAIL` (the installer's placeholder admin is replaced),
`storage/installed`, and `core_config installation.completed=1`. That is deliberately more than the
test database's migrated, patched-and-seeded baseline, which never carries an administrator. The provisioning
path can erase and rebuild too — including a new `APP_KEY` — but only when the wipe is asked for
outright: `bash scripts/provision-dev.sh --reinstall --discard-existing-data`. `--reinstall` on its
own refuses before doing anything (see "Reinstall: the wipe needs an explicit opt-in").

## The test database

The suite never touches the development database. `phpunit.xml` pins the test connection to
`sijilna_test` on the same container:

```xml
<server name="DB_CONNECTION" value="mysql" force="true" />
<server name="DB_HOST" value="127.0.0.1" force="true" />
<server name="DB_PORT" value="3306" force="true" />
<server name="DB_DATABASE" value="sijilna_test" force="true" />
<env    name="DB_CONNECTION" value="mysql" force="true" />
<env    name="DB_HOST" value="127.0.0.1" force="true" />
<env    name="DB_PORT" value="3306" force="true" />
<env    name="DB_DATABASE" value="sijilna_test" force="true" />
```

None of that is a secret, which is why it is committed: a database name, a host and a port. There is
deliberately no `DB_PASSWORD` and no `DB_USERNAME` in `phpunit.xml` — the credential stays in
`.env`, where it already lives, and the suite inherits it. Before this was added the suite inherited
`DB_DATABASE=sijilna` from `.env` as well, so the first test written with `RefreshDatabase` would have
run `migrate:fresh` against the live development database.

Each key is set twice on purpose. `<env>` sets the process environment and `$_ENV`; `<server>` sets
`$_SERVER`. Laravel's dotenv repository reads `$_SERVER` first, so with `<env>` alone
`DB_DATABASE=sijilna php artisan test` still resolved to `sijilna` — the `<server>` entries are what
make the pin hold against an inherited variable, and `force="true"` stops PHPUnit from deferring to a
variable that is already set. The pin is therefore not overridable from the shell; changing it means
editing `phpunit.xml`.

### Creating it: one script, local and CI

```bash
make test-db          # -> bash scripts/prepare-test-db.sh
make test             # migrate + patch + seed, then run the suite
```

Both `make test-db` and the CI workflow call **`scripts/prepare-test-db.sh`**, so the local gate and
the CI gate use the same provisioning path and cannot drift apart. The script reads the database
name from `phpunit.xml` — the pin above is the single source of truth — and resolves the connection
the way the application does: the caller's environment first, then `.env`. It creates the database
if it is absent, grants the application user (`DB_USERNAME`, `sijilna` here) full access to it, then
migrates, runs the registered data patches and seeds it. The application's database user is created by the container with a grant on
`sijilna` only, which is why the create-and-grant step exists and why it needs a privileged user.

Creation is attempted over PDO first, because PDO behaves identically on a CI runner and on this
machine: as `root` with `DB_ROOT_PASSWORD` when that is set (the local container), otherwise as the
application user itself (on the CI service container that user is `root`). Only if every PDO attempt
fails does the script fall back to `docker exec` into the MySQL container. No host `mysql` client is
required on either side, and when no route works the script exits non-zero naming exactly what is
missing instead of leaving the suite to fail confusingly later.

`bash scripts/prepare-test-db.sh --check` is the read-only dry run: it prints the resolved database,
host, port, user and the action it would take, and writes nothing.

Ensure mode (the default) also drops every stale parallel worker database matching
`{pin}_test_<token>` and prints each name dropped: the `ParallelTesting::setUpTestDatabase`
seed callback in `tests/TestCase.php` only fires when a worker database is created, so one
left unseeded by an older run would stay unseeded until it is dropped and recreated. `--check`
stays read-only and only reports how many exist.

Because every worktree pins the same test database and shares one MySQL server, ensure mode
first refuses — naming the databases — when a worker database has a live connection
(`information_schema.processlist`): another lane's running `pest --parallel` workers are in
use, not stale, and dropping them mid-run is the failure this guards (crm-z9s). Wait for that
run to finish and re-run `make test-db`; `--check` reports `active_worker_databases` so a lane
can tell beforehand whether an ensure run would refuse.

The script is idempotent, and both targets can be re-run at any time. `make test` migrates, runs the data patches and seeds
before it runs because the suite uses `DatabaseTransactions` against a migrated, patched, seeded database —
the schema, data patches and seed data a freshly provisioned instance has, administrator row included
(`UserSeeder` inserts admin id=1, and `sijilna_test.users` holds exactly that row). The script
refuses, before it creates or migrates anything, when `bootstrap/cache/config.php` exists (a cached
config beats both `.env` and `phpunit.xml`) and when the pin names the live database.

CI used to rewrite `.env` to `DB_DATABASE=sijilna` and install against that database, but never
created or migrated the pinned `sijilna_test`, so the suite ran against a database that had never
been prepared. That is exactly the defect this path removes: a database name added to `phpunit.xml`
must be provisioned by the same step in both places. The CI workflow now calls this script between
the installer and the pest run, and pins the MySQL service to host port 3306 so the suite's
`DB_PORT` pin is reachable there too.

### When the test database is missing

`make test` refuses before it starts, naming the database and the fix:

```text
test: test database 'sijilna_test' does not exist on crm-platform-mysql - run: make test-db
```

Bypassing the Makefile and running `php artisan test` directly is safe but not loud: Laravel's
`migrate --force` creates a missing MySQL database itself
(`vendor/laravel/framework/src/Illuminate/Database/Console/Migrations/MigrateCommand.php`), and the
application user can create `sijilna_test` because its grant is `ALL PRIVILEGES ON sijilna_test.*` — so
the suite silently creates and migrates the **test** database. It cannot fall back to `sijilna`: the
pin above is what decides the target, and `make test` additionally refuses when `phpunit.xml` pins the
live database name or pins nothing at all, or when `bootstrap/cache/config.php` exists (a cached
config beats both `.env` and `phpunit.xml`, so run `php artisan config:clear`).

### A second install

The four pinned values describe the default instance: `127.0.0.1:3306`, database `sijilna_test`. A
second checkout provisioned with its own `SIJILNA_DB_HOST_PORT` (see [Adding a second
install](#adding-a-second-install)) must have those values changed in its own `phpunit.xml`, and its
`make test-db` will then create the database on its own server. Leaving them alone means the tests of
the second checkout run against the first install's test database. `scripts/prepare-test-db.sh`
warns when the pinned `DB_HOST`/`DB_PORT` disagree with what the environment and `.env` resolve, so
the two can be brought back together before the suite runs.

## What `scripts/provision-dev.sh` does

One command sets up a fresh clone or a fresh machine:

```bash
bash scripts/provision-dev.sh            # http://127.0.0.1:8000
bash scripts/provision-dev.sh --port 8001
bash scripts/provision-dev.sh --check-env
```

It runs, in order:

1. **Prerequisite check** — PHP >= 8.3, the PHP extensions composer's platform requirements need
   (plus `pdo_mysql` and `intl`, which `Webkul\Core` uses for `NumberFormatter`), `composer`,
   `docker` (and a reachable Docker daemon), `node` and `make`. It lists everything missing and exits 1
   rather than half-provisioning.
2. **`.env`** — copied from `.env.example` only when absent. Whenever this run creates `.env` **or**
   creates the container (the *create path*), the script writes the whole connection block from its
   own values: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=SIJILNA_DB_HOST_PORT`,
   `DB_DATABASE=SIJILNA_DB_NAME`, `DB_USERNAME=SIJILNA_DB_USER` (which itself defaults to
   `SIJILNA_DB_NAME`, so two installs on one MySQL server do not share a username), `DB_PASSWORD`
   (generated when empty), `APP_URL=http://127.0.0.1:$PORT` — or `SIJILNA_APP_URL` when that is set —
   and `SESSION_COOKIE`, derived from the database name (see below). It upserts every
   key; it never falls back to set-if-unset, because `.env.example` ships a value for all of them
   and set-if-unset would keep the placeholders (`DB_USERNAME=root`, `DB_PORT=3306`,
   `DB_DATABASE=laravel-crm`, `APP_URL=http://localhost`) while the container is created from the
   script's values — an application and a database that disagree about user, port and name.
   If `.env` **and** the container both already existed (the *reuse path*, i.e. a live instance),
   `.env` is left byte-for-byte untouched: the container's real published port and its
   `MYSQL_DATABASE`/`MYSQL_USER` are read back with `docker inspect`, and every disagreement among
   `DB_HOST`, `DB_PORT`, `DB_DATABASE` and `DB_USERNAME` is printed as a warning. `SESSION_COOKIE` is
   written on the create path only, so an existing instance keeps whatever cookie name it already has.
3. **MySQL** — creates the container `crm-platform-mysql` on the **named** volume
   `crm-platform-mysql-data` if it does not exist, otherwise reuses (and starts) it. If the existing
   container is not backed by that named volume, the script refuses and prints the rebuild command.
4. **Dependencies** — `composer install`.
5. **Front-end assets** — `make assets` when any expected build output is missing, so a fresh
   clone has `public/build`, `public/{admin,installer,webform,sijilna-ui}/build` ready without a
   manual step. On a re-run with the outputs already present it skips the rebuild.
6. **`APP_KEY`** — `php artisan key:generate` only when `APP_KEY` is empty. The script never
   re-generates it on an installed app, because that would invalidate encrypted data. The schema
   installer in step 7 does not have that restraint — see [The installer rotates
   `APP_KEY`](#the-installer-rotates-app_key) below.
7. **Schema** — `php artisan sijilna:install --skip-env-check --skip-admin-creation --no-interaction`
   when the app is not yet installed, with `--discard-existing-data` appended on the reinstall path.
   The installer is fenced: it refuses to run `migrate:fresh` over a database that already holds an
   installed application (administrator rows, or `installation.completed`) unless that flag is
   given, and the script passes it only behind its own explicit opt-in.
8. **Admin user** — only on a fresh install. The script counts the `users` table **before** the
   schema step, because the installer seeds a placeholder `admin@example.com` row and a later count
   could not tell a fresh install from a provisioned one. No rows yet (or `--reinstall`) means the
   account is created from `SIJILNA_ADMIN_EMAIL` + `SIJILNA_ADMIN_PASSWORD`; both are **required** and
   have **no default**, so a fresh install without them fails here, before anything is written or
   wiped. If the instance already has users, the step is skipped with a message and provisioning
   still exits 0.
9. **Dev server** — `php artisan serve` detached on `127.0.0.1:$PORT`, logging to `storage/logs/serve.log`.

`bash scripts/provision-dev.sh --check-env` resolves and prints, for the whole connection block
(`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `APP_URL`) plus
the per-instance `SESSION_COOKIE`, the value and the action the run would take — `upsert` on the
create path, `keep`/`warn` per key on the reuse path, plus the container's real published
host/port/database/username. It then exits without writing anything. It is the dry run for the rules
in step 2.

**Re-running is safe.** The container is reused, `.env` is not rewritten, `APP_KEY` is not
regenerated, the installer — which internally runs `migrate:fresh` — is skipped whenever
`storage/installed` exists, and the admin account is left exactly as it is. Use `--reinstall` only
when you actually want the database erased and rebuilt, and note that it refuses unless
`--discard-existing-data` is given as well; that path does require an admin credential, because the
installer destroys the old one.

## Reinstall: the wipe needs an explicit opt-in

The installer will not rebuild the schema over a database that already holds an administrator, so
`--reinstall` cannot deliver the wipe it used to promise on its own. The two flags are deliberate:

```bash
bash scripts/provision-dev.sh --reinstall --discard-existing-data   # erases and rebuilds
bash scripts/provision-dev.sh --reinstall                            # refuses, changes nothing
```

`--discard-existing-data` implies `--reinstall` and is forwarded to `sijilna:install`. Without it
the script stops before the prerequisite check, before `composer install` and before any
`config:clear`, and prints both the recovery below and this opt-in.

**A missing marker is not a reinstall.** If the database is the one you mean and only
`storage/installed` is gone — a fresh clone, a moved checkout, a restored dump — recreate the marker
instead. Its content is never read, only its existence:

```bash
touch storage/installed
```

## Why the interactive installer is bypassed

`php artisan sijilna:install` wrapped in `Laravel\Prompts` cannot be driven unattended: the
prompts pre-fill their own defaults and never receive EOF, so a scripted invocation blocks forever
instead of accepting input. There is no supported "answer every question" flag, so provisioning uses
the two-step path that is known to work on this machine:

```bash
php artisan sijilna:install --skip-env-check --skip-admin-creation --no-interaction
SIJILNA_ADMIN_EMAIL='admin@client.test' SIJILNA_ADMIN_PASSWORD='<chosen-password>' \
  php scripts/create-admin.php
```

`scripts/create-admin.php` reproduces the admin step of the installer exactly (the `users` row with
`role_id=1, status=1`, bcrypt cost 10; the `storage/installed` marker; the `core_config` row
`installation.completed=1`; clearing `storage/installing`). It updates an existing account instead of
inserting a second one, so running it twice leaves one user — but provisioning runs it only on a
fresh install, so this update path is for deliberate changes. It does **not** dispatch the
`sijilna.installed` event, because that event's only listener POSTs the admin name, email and domain
to the vendor updates endpoint — telemetry with no effect on the install.

The account it creates takes its email and password from the environment. **Neither has a default**,
and that is deliberate: a default would be a credential literal in this repository, and a bare
re-run would silently reset an existing admin's password. With either variable missing,
`create-admin.php` names both of them, exits 1 and writes nothing. `SIJILNA_ADMIN_NAME` is the only
optional one (default `Mohamed Ashraf`).

```bash
SIJILNA_ADMIN_EMAIL='admin@client.test' SIJILNA_ADMIN_PASSWORD='<chosen-password>' \
SIJILNA_ADMIN_NAME='Mohamed Ashraf' php scripts/create-admin.php
```

## Running the app

Use `make serve`, `make stop`, `make restart` and `make status` for daily work; they wrap the commands
below, including the process identification and the ownership checks. The raw commands are kept here
because they are what those targets do, and because they are what to reach for when `make` itself is
not available.

```bash
# start (detached)
setsid nohup php artisan serve --host=127.0.0.1 --port=8000 > storage/logs/serve.log 2>&1 < /dev/null &

# which pid is serving: the supervisor, and the child that actually owns the port
pgrep -f '^php artisan serve'
ss -ltnpH | grep -F '127.0.0.1:8000'

# stop - the anchor is not optional: a plain `pkill -f 'php artisan serve'` re-reads the full command
# line of every process, so it also matches - and kills - whatever shell or script merely mentions
# that text, including the one running the command.
pkill -f '^php artisan serve --host=127\.0\.0\.1 --port=8000$'
ss -ltn | grep -q ':8000' && pkill -f '^/usr/bin/php8\.5 -S 127\.0\.0\.1:8000'   # fallback

# restart = stop, then start again
```

Check it: `curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8000/admin/login` should print
`200`. Logs are in `storage/logs/`; `storage/logs/serve.log` is the dev server's request log, and
`storage/logs/laravel.log` appears only when the application reports an error.

MySQL is the Docker container on `127.0.0.1:3306` only (`-p 127.0.0.1:3306:3306`), so it is not
reachable from the LAN:

```bash
docker ps --filter name=crm-platform-mysql
docker exec -it crm-platform-mysql mysql -usijilna -p sijilna
```

## Where credentials live

`.env` is gitignored, so it never leaves the machine, and it holds the database password
(`DB_PASSWORD`), the application key (`APP_KEY`) and — when this script created the container — the
MySQL root password (`DB_ROOT_PASSWORD`). Passwords generated by the script are random 32-hex values
and are written only when the key is empty. If the container predates the script, `DB_ROOT_PASSWORD`
holds whatever it was created with; the root password of an existing container cannot be read back
out of it.

Current local development login:

| Field | Value |
| ----- | ----- |
| URL | http://127.0.0.1:8000/admin/login |
| Email | set with `SIJILNA_ADMIN_EMAIL` when the instance was provisioned |
| Password | set with `SIJILNA_ADMIN_PASSWORD` when the instance was provisioned |

No credential is stored in this repository, and there is no default credential to fall back on.
Provisioning will not change the account on an instance that already has users: the admin step runs
only on a genuinely fresh install, so re-running `provision-dev.sh` cannot reset the password of a
live instance. To change the account deliberately, run the admin step on its own with the values you
want — it updates the existing row instead of adding a second user:

```bash
SIJILNA_ADMIN_EMAIL='you@example.com' SIJILNA_ADMIN_PASSWORD='<chosen-password>' \
SIJILNA_ADMIN_NAME='Mohamed Ashraf' php scripts/create-admin.php
```

Any credential that was ever used here is a development credential. Always set a private
`SIJILNA_ADMIN_PASSWORD` (or change it in the admin UI) for anything a client can reach.

## Adding a second install

Use a separate directory, a separate DB name, a separate `.env`, a separate port and its own
container + volume — one database per client, never a shared one:

```bash
git clone <repo> /srv/crm-client-b
cd /srv/crm-client-b
SIJILNA_APP_PORT=8001 \
SIJILNA_DB_CONTAINER=crm-client-b-mysql \
SIJILNA_DB_VOLUME=crm-client-b-mysql-data \
SIJILNA_DB_HOST_PORT=3307 \
SIJILNA_DB_NAME=sijilna_client_b \
SIJILNA_DB_USER=sijilna_client_b \
SIJILNA_ADMIN_NAME='Client B Admin' \
SIJILNA_ADMIN_EMAIL=admin@client-b.test \
SIJILNA_ADMIN_PASSWORD='<chosen-password>' \
bash scripts/provision-dev.sh
```

This is a fresh install, so `SIJILNA_ADMIN_EMAIL` and `SIJILNA_ADMIN_PASSWORD` are required here —
there is no default to inherit from the first install.

Every `SIJILNA_*` value above reaches the application and the container, because the create path
upserts the whole connection block: `DB_DATABASE=SIJILNA_DB_NAME`, `DB_USERNAME=SIJILNA_DB_USER`,
`DB_PORT=SIJILNA_DB_HOST_PORT` (the same port is passed to `docker run -p`), and
`APP_URL=http://127.0.0.1:SIJILNA_APP_PORT`. Set `SIJILNA_APP_URL` when the instance is reached
through some other address.

Nothing is shared with the first install: not the directory, not the `.env`, not the database, not
the volume, not the port, not the database username, and not the session cookie.

`SIJILNA_DB_USER` is optional in the recipe because it now defaults to `SIJILNA_DB_NAME`, but setting
it explicitly is clearer — and it must match what the container was created with (`docker run -e
MYSQL_USER=...`), because the application connects with `DB_USERNAME`.

### Session cookies do not follow the port

Browsers scope cookies by host and ignore the port, so both installs would otherwise present themselves
to `127.0.0.1` as `sijilna_crm_session` and one login would evict the other. On the create path the
script therefore writes `SESSION_COOKIE` into `.env`, derived from the instance's own database name
(`sijilna_crm_session_sijilna_client_b` here; `config/session.php` reads the name from
`env('SESSION_COOKIE')`). Set `SIJILNA_SESSION_COOKIE` to override it — an existing instance is on the
reuse path, so it is never rewritten there. The `XSRF-TOKEN` cookie name, by contrast, is hardcoded
in `Illuminate\Foundation\Http\Middleware\VerifyCsrfToken` with no config hook, so it stays shared;
that is harmless, because it is bound to the session's CSRF token and the sessions are now distinct.

## The installer rotates `APP_KEY`

`sijilna:install` runs `key:generate` itself. It prints `Generating key` and overwrites the
`APP_KEY` written one step earlier, with no confirmation and no warning that anything was replaced.

- On a **fresh install** this is harmless — nothing was encrypted with the previous key yet.
- On `--reinstall --discard-existing-data` it rotates the key *as well as* wiping the database. That
  is the part the wipe warning does not mention. That combination is only safe on a throwaway
  instance.

For a client, key rotation is destructive even when the database survives: every value encrypted
with the old key (`APP_KEY`-encrypted columns, any `Crypt::encrypt` data) becomes undecryptable, and
every active session is invalidated so all users are logged out. Never run the installer — with or
without both flags — against a client instance that holds data.

## Backups: dump, verify, rehearse

The product has three backup commands and one rule: **a dump nobody has restored is a hypothesis.**
`scripts/backup-db.sh` writes the dump and the manifest that describes it, `scripts/restore-rehearsal.sh`
proves a dump restores, and `scripts/verify-restored-login.php` (called by the rehearsal) proves an
administrator can actually sign in against the restored rows. The operator procedure, the retention
policy and the measured rehearsal result are in `docs/ops/incident-response.md` §5–§6.

```bash
make backup            # -> bash scripts/backup-db.sh
make backup-verify     # -> bash scripts/backup-db.sh --verify
make backup-rehearse   # -> bash scripts/restore-rehearsal.sh
```

### `scripts/backup-db.sh`

| | |
| --- | --- |
| Writes | `$HOME/backups/crm-platform/<db>-<YYYYMMDDTHHMMSSZ>.sql.gz` and `<same>.manifest` |
| Reads | the live database with `mysqldump` inside the container, as the `.env` user |
| Flags | `--verify [FILE]`, `--list`, `--sync-offsite`, `--help` |
| Environment | `BACKUP_DIR` (`$HOME/backups/crm-platform`), `KEEP_DAILY` 14, `KEEP_WEEKLY` 8, `KEEP_MONTHLY` 6, `DB_CONTAINER`, the usual `DB_*` (caller's environment wins over `.env`), plus `BACKUP_DATABASES`, `BACKUP_OFFSITE_DIR` and `BACKUP_OFFSITE_RSYNC` (below) |

Details that matter:

- **Consistent, and it does not lock the CRM.** `--single-transaction` gives an InnoDB snapshot without
  table locks, `--quick` streams instead of buffering a table, `--routines --triggers --events` keep
  what a plain data dump drops, `--databases` makes the file self-contained, `--no-tablespaces`
  silences the `PROCESS` warning below, and `--set-gtid-purged=OFF` keeps the file importable without
  `SUPER` if GTID is ever enabled.
- **A dump is validated before it is promoted.** gzip must accept it and it must end with mysqldump's
  `-- Dump completed` trailer, which is written last. A truncated file is deleted, never renamed,
  because a half-written `.sql` is worse than none.
- **The manifest records what a restore must reproduce**: `dump_sha256`, `dump_bytes`,
  `uncompressed_bytes`, `database`, `container`, `server_version`, `tables`, the `rows_*` counts for
  `leads`, `persons`, `organizations`, `products`, `quotes`, `quote_items`, `activities`, `emails` and
  `users`, the flags used, the `dump_duration`, the `checkout_commit` (and `checkout_dirty`), and
  `app_key_sha256` — a fingerprint of `APP_KEY`, never the key. The counts are read immediately before
  the dump and read again after it; a difference is recorded as `counts_stable=no` rather than hidden.
- **Retention is enforced here, not hoped for**: the newest dump per day for `KEEP_DAILY` days, per
  ISO week for `KEEP_WEEKLY` weeks, and per calendar month for `KEEP_MONTHLY` months — the union, as
  restic does it, so any policy that keeps a file keeps it. At one dump a day that settles at roughly
  20–24 files. Only names matching the timestamp pattern are ever deleted; a hand-taken dump such as
  `sijilna-2026-11-05-1422.sql` does not match and is never touched (`--list` says so explicitly).
  The buckets are **per database**: each client keeps its own daily/weekly/monthly set, so one
  client's dump can never crowd another client's out of the same day bucket.
- **Per-client fan-out.** `BACKUP_DATABASES="client_a client_b"` dumps each named database in turn
  (one client's failure does not stop the others, and the run as a whole still fails). Unset, only
  `DB_DATABASE` is dumped, exactly as before. Names are restricted to `[A-Za-z0-9_-]` so the dump
  filename pattern retention prunes by always holds.
- **Off-host copy.** Set `BACKUP_OFFSITE_DIR=<dir on another host/mount>` or
  `BACKUP_OFFSITE_RSYNC=<user@host:/path/>` and every new dump and manifest are copied there and
  proved by sha256 at the destination before the run may report OK; a failed or unverifiable copy
  fails that database's dump (the local file stays). The manifest records `offsite_destination`,
  `offsite_sha256` and `offsite_copied_at`. `--sync-offsite` backfills every managed dump already in
  `BACKUP_DIR` the same way. Neither variable has a default destination — provisioning the off-host
  machine or bucket, and setting the variables for the nightly timer, is an operator step (see
  crm-7rj). For the systemd user timer, add `Environment=` lines in a drop-in
  (`systemctl --user edit crm-platform-backup.service`).
- **The destination is checked, not assumed.** The directory is created mode 700 and each file 600,
  because a dump holds live client rows and every user's bcrypt password hash. A `BACKUP_DIR` inside
  the checkout is refused unless `git check-ignore` proves the path is ignored — `storage/backups/`
  qualifies at `.gitignore:37`, and the script prints the `.gitignore` line it matched.

### `scripts/restore-rehearsal.sh`

Restores the newest dump (or `--dump FILE`) into a throwaway database and proves the restore is real:

1. verifies the dump against its manifest, with the same code `make backup-verify` runs;
2. records the live table count and row counts **before** creating anything;
3. creates the throwaway database — its name **must end in `_rehearsal`**, and it is refused if it is
   the live database, the database `phpunit.xml` pins, or a MySQL system schema;
4. strips the dump's own `CREATE DATABASE` / `USE` statements and **asserts none are left before
   importing**, because `--databases` output would otherwise write to the live database. This is the
   guard that stops a rehearsal becoming a second 2026-11-08;
5. compares the restored counts with the manifest, table by table, and fails on any difference;
6. proves a real login against the restored data (see below), then re-reads the live counts and fails
   if they moved — the evidence that the import stayed in the throwaway database;
7. drops the throwaway database and confirms it is gone from `information_schema`. `--keep` leaves it.

It refuses to run at all while `bootstrap/cache/config.php` exists, because a cached config beats the
`DB_DATABASE` the rehearsal exports, and the login proof **writes** a password into a users row.

### `scripts/verify-restored-login.php`

The row count is not the proof; the password column is bcrypt, so bcrypt is the proof. Against the
restored database only, and with a password generated per run that is never printed: every restored
`users` row must carry a 60-character bcrypt cost-10 hash; the restored hash for the chosen
administrator must *reject* a wrong password (negative control); `Hash::check()` must accept the
rehearsal password read back from that row after writing it; `Auth::guard('user')->attempt()` — the
same guard the login controller calls — must authenticate it; and
`bouncer()->hasPermission('dashboard')` must resolve the restored `roles` row.

### Scheduling

`scripts/systemd/crm-platform-backup.timer` runs `make backup` nightly at 02:40 as a systemd **user**
timer (`Persistent=true`), which is how scheduled work already runs on this host — `homelab-pull.timer`
pulls the offsite restic repository at 03:30 and `homelab-backup.timer` runs the homelab host's own
backup at 03:00. Nothing in this repository installs Laravel's `schedule:run`, so there is no second
mechanism. The units are templates with `@CHECKOUT@`; install them with the commands in
`docs/ops/incident-response.md` §6.

### The raw commands, and what is still not covered

`mysqldump` run as the application user prints this and still succeeds:

```text
mysqldump: Error: 'Access denied; you need (at least one of) the PROCESS privilege(s) for this
operation when trying to dump tablespaces'
```

The line is **noise, not failure**: the command exits `0` and the dump is complete and restorable
(verified by dumping, dropping the database and restoring it). MySQL 8.4 needs `PROCESS` to dump
tablespace metadata, which the application user does not have — the data itself is unaffected. Add
`--no-tablespaces` to silence it; the dump is otherwise identical.

Dump and restore by hand (substitute the container, application user and database name from the
instance's `.env`), for a machine with no `make`:

```bash
docker exec -e MYSQL_PWD="<app-password>" <container> \
  mysqldump -u<app-user> --no-tablespaces --databases <db-name> \
  | gzip -9 > "<db-name>-$(date -u +%Y%m%dT%H%M%SZ).sql.gz"

gzip -dc "<db-name>-<timestamp>.sql.gz" \
  | docker exec -i -e MYSQL_PWD="<app-password>" <container> mysql -u<app-user> <db-name>
```

For the default provisioned instance that is container `crm-platform-mysql`, user `sijilna`, database
`sijilna`; a second install uses the `SIJILNA_DB_CONTAINER` / `SIJILNA_DB_USER` / `SIJILNA_DB_NAME` values
from its own recipe above, and `scripts/backup-db.sh` picks those up from its own `.env` with no flags.

One thing this repository still does not do, and never claims: **no restore has been rehearsed on a
client instance** — only on the development database. An off-host copy now happens whenever
`BACKUP_OFFSITE_DIR` or `BACKUP_OFFSITE_RSYNC` is configured, but until an operator provisions a
real destination and sets one of those variables, dumps remain on this host's disk only. Keep `APP_KEY` with the dump:
restoring the data without it leaves encrypted values unreadable, and the manifest's `app_key_sha256`
is how you check you have the right one.

## Disk usage: threshold check

`scripts/check-disk-usage.sh` measures each watched path with `df` and alerts at a stated usage threshold (default `DISK_WARN_PERCENT=85`, paths from `DISK_CHECK_PATHS`, default `/`), sending one Telegram alert per breached path per cooldown (`DISK_ALERT_COOLDOWN_SECONDS`, default one day) through the same `/opt/homelab/backup.env` credentials `deploy.sh` uses. Exit codes are `0` below threshold, `1` at or above it, and `2` when a path cannot be measured. `--dry-run` reports and exits exactly as a real run would, without sending or touching `DISK_ALERT_STATE_FILE` — `--threshold 0 --dry-run` is the proof path. `scripts/systemd/sijilna-disk-check.{service,timer}` run it hourly as a systemd user timer; install commands and the retention table it belongs to are in `deploy/README.md` ("Logs, retention, uploads and disk growth"). `tests/Unit/LogRotationDiskCheckTest.php` drives the script black-box with synthetic thresholds and state files.
## Deliverability DNS check: `scripts/check-deliverability-dns.sh`

Read-only, credential-free form of step 8 in
[`../docs/ops/email-deliverability.md`](../docs/ops/email-deliverability.md):
`scripts/check-deliverability-dns.sh <domain> [--expect-spf-include <token>] [--dkim-selector <name>] [--expect-dmarc-policy none|quarantine|reject]`
resolves SPF (exactly one record, expected includes, closing qualifier),
DMARC (one record, published `p=`, `rua` present) and each DKIM selector
(delegated CNAME or app-side TXT, live non-revoked key), prints the MX set
as information, and exits 0 only when every requested check passes (2 on
usage error or missing `dig`). It never prints the provider ownership TXT
or DKIM key material. A green run proves the records are published; inbox
placement still needs the runbook's seed matrix, and a DMARC ramp still
needs a human `rua` review. `DIG_BIN` overrides the `dig` executable so
tests and offline mirrors can answer from fixtures.

## Known gaps in the generated `.env`

These keys keep `.env.example`'s placeholder value after provisioning. None of them stops a fresh
install — the application boots and the admin logs in — but each one leaves the feature below
broken until it is configured:

- `MAIL_HOST=mailhog` / `MAIL_PORT=1025` — there is no `mailhog` container, so anything that sends
  mail (invitations, password resets, notifications) cannot connect. Mail settings are a deliberate
  later decision, not part of provisioning.
- `IMAP_HOST=imap.example.com` with `IMAP_USERNAME=your_username` / `IMAP_PASSWORD=your_password` —
  the IMAP inbox feature cannot connect, so inbound-email sync does not work.
- `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` and `AWS_BUCKET` — empty, so S3-backed file storage
  is unavailable and local storage is used instead.
- `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` — empty, so Google sign-in and Calendar integration
  are not configured.
- `PUSHER_APP_ID` / `PUSHER_APP_KEY` / `PUSHER_APP_SECRET` — empty, so broadcasting is not
  configured.

Set them in `.env` for a real instance; provisioning does not invent credentials for third-party
services.

## Before a client sees an instance

A dev-provisioned instance is not production. At minimum:

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, a real `APP_URL=https://crm.client.example`,
  `LOG_LEVEL=warning` (or `error`), and real mail/queue settings.
- `composer install --no-dev --optimize-autoloader` — this is what removes the debug bar
  (`barryvdh/laravel-debugbar` is a dev dependency) and other development packages.
- `php artisan optimize` (config/route/view caches) after the environment is final.
- `make assets` if you changed anything under front-end sources; it rebuilds every Vite bundle from the pinned lockfiles.
- Serve with a real web server (nginx/Apache + PHP-FPM) against `public/`, not `artisan serve`.
- Keep `APP_KEY` and the database; do not re-run `sijilna:install`, which runs `migrate:fresh`.
- Set the admin password to something private:
  `SIJILNA_ADMIN_EMAIL=... SIJILNA_ADMIN_PASSWORD='<chosen-password>' php scripts/create-admin.php`
  (both are required — there is no default).
- Make sure `storage/` survives deploys, or rely on the `installation.completed` flag recorded in
  `core_config` — either one keeps the installer closed.

The dev server also logs every request to `storage/logs/serve.log`; that file should not be shipped
to a production host.

## Known quirk

`composer.json` pins the Composer platform to `php: 8.3.30`, so installing and running on a newer
PHP (this machine runs 8.5.4) is expected and supported. Because of that pin, a bare
`composer check-platform-reqs` reports `phpoffice/phpspreadsheet`'s `< 8.5` bound as **failed** and
Composer prints a "PHP version ... / Run the diagnose command" banner. `composer install` resolves
against the pinned platform and succeeds; the failure is an artifact of the pin, not a broken
checkout.
