<!-- Context: guides/testing.md | Priority: high | Version: 1.6 | Updated: 2026-12-26 -->

# Testing

Pest 3 (`^3.0`) on PHPUnit, run against a dedicated database, never the live
one.

## How to run

```bash
make test      # migrate + data patches + seed sijilna_test, then php artisan test --compact
make test-db   # -> bash scripts/prepare-test-db.sh (idempotent)
make php-lint  # php -l sweep of tracked PHP under CI's PHP 8.3 (Docker, else local PHP warns)
bash scripts/prepare-test-db.sh --check   # read-only: resolved db/host/port/user + action
```

`make php-lint` syntax-checks every tracked project PHP file with `php:8.3-cli` when Docker is
usable, falling back to local PHP with a version warning: local PHP is 8.5 while CI is 8.3, so
8.4-only syntax can pass locally and break CI. CI runs the same `php -l` sweep before Pest, and
`Php83SyntaxTest` tokenizes the same files for unparenthesised new-expression dereferences
(`new Foo()->bar()`, `new $class()->method()`, `new Foo()::CONST`).

`make test-db` and CI call the **same** script, `scripts/prepare-test-db.sh`. It reads
`sijilna_test` from `phpunit.xml` (the pin, not the command line), resolves the connection from the
caller's environment then `.env`, creates the database and grants the `.env` user, then migrates it,
runs `sijilna:data-patches` and seeds it. Because both gates run one path, adding a database name to
`phpunit.xml` without provisioning it is the exact failure mode that turned the CI Pest job red once —
do not repeat it.

`make test` refuses to start when the test database is missing, when
`phpunit.xml` pins the live database name or pins nothing, when the container is
stopped, or when `bootstrap/cache/config.php` exists (a cached config beats both
`.env` and `phpunit.xml`; clear it with `php artisan config:clear`). `make
test-db` refuses for the same cached-config reason, before it creates or migrates
anything — otherwise it would create, migrate and seed whatever database the
cache names while its guards read `phpunit.xml`.

**One `make test-db` at a time per MySQL server.** Every worktree pins
`sijilna_test` and all lanes share the one `crm-platform-mysql` container, so
ensure mode cannot tell its own stale `{pin}_test_*` worker databases from
another lane's live ones by name alone. It therefore refuses — on both the PDO
route and the docker fallback, before dropping or migrating anything — when
`information_schema.processlist` shows a live connection to a worker
database, and names the databases it refused on. The fix is to wait for the
other lane's `pest --parallel` run to finish and re-run `make test-db`; the
worker databases are disposable, so nothing is lost by waiting.
`bash scripts/prepare-test-db.sh --check` stays read-only and reports
`active_worker_databases` (with each name) so a lane can see whether an
ensure run would refuse before starting one. The check is a snapshot just
before the purge: a worker process that connects after it can still lose its
database to a later purge, so do not start a parallel run against a server
where another lane is about to provision the test database.

Current result on this machine (2026-11-30): `make test` exits **0**,
`352 passed (1195 assertions)`, zero deprecations. "Deprecated" was Pest's marker
for tests that trigger framework deprecation notices — the old baseline read
`290 deprecated, 11 passed` because `config/database.php` passed
`PDO::MYSQL_ATTR_SSL_CA` into the options array, which PHP 8.5 deprecates. That
is fixed, and `phpunit.xml` sets no `failOnDeprecation`, so a regression would
be quiet again.

## `make test` is not the CI gate

CI runs `vendor/bin/pest --parallel` (`.github/workflows/ci.yml`). `make test` is
sequential on this machine's PHP, so a green `make test` has shipped a red CI
more than once. Three ways that happens:

- **Parallel clones are migrated, patched and seeded at creation.** Each worker gets
  `{db}_test_{token}`; `Tests\TestCase::createApplication()` registers a
  `ParallelTesting::setUpTestDatabase` callback that runs `sijilna:data-patches`
  then `db:seed` when the worker database is created (after `migrate`, before the
  test's transaction opens), so every worker starts from the same patched and
  seeded baseline as `sijilna_test`. `ParallelSeedBaselineTest` pins that baseline. The
  callback only fires on creation, so a worker database left over from before seeding
  existed stays unseeded: `make test-db` (ensure mode) drops every
  `{pin}_test_*` database that has no live connection and prints each name;
  `--check` only reports the stale and active counts. Never put a literal
  seeded id in a fixture: interpolate `getDefaultAdmin()->id`.
- **Scratch-database files must never take `DatabaseTransactions`.**
  `InstallerTargetDatabaseTest`, `InstallerWebMigrationFenceTest` and
  `FreshInstallDataPatchesTest` open their own connection and CREATE/DROP
  DATABASE, and DDL implicit-commits, so a surrounding transaction would corrupt
  their setup. The remaining trait-free Feature files touch no database (file
  reads, pure rendering, mocked transports), so there is nothing to roll back.
- **PHP version moves constants.** `PDO::MYSQL_ATTR_SSL_CA` is `1008` on 8.5 and
  `1009` before it, and `symfony/polyfill-php84` defines `Pdo\Mysql` on PHP < 8.4
  by aliasing that same constant. Derive an option key from the constants at
  runtime; never hardcode either number in a test.
- **Locale parity is a gate.** `tests/Feature/Lang/LocaleParityTest.php` runs
  in `make test` and CI's `pest --parallel` over `Admin`, `GoogleContact`,
  `Installer` and `WebForm`: English is the source, so a non-English locale may
  omit an English key (the translator falls back to `en`, proved in the test)
  but any key English does not define fails. The test also ports the
  untranslated-English-phrase check with an empty `BACKLOG` (fails on growth or
  shrink), and scans static `trans`/`__`/`@lang` keys in the four packages' PHP
  and Blade against their `en/app.php`. Add a new string to `en/app.php` only;
  the nine translated locales fall back to English until it is translated.

Before pushing, run both: `vendor/bin/pest --parallel` (the locale gate is part
of Pest) and, when your change touches browser UI, the Playwright suite from
`packages/Webkul/Admin/tests/e2e-pw`.

## Locating an element in the e2e suite

Never match a datagrid row action by its **utility class list** — not an exact
`@class` string, not a full CSS class chain. The utilities on that span move
whenever hit-area or RTL work touches it: a 44px hit area replaced `p-1.5` with
`inline-flex h-11 w-12`, and three locators asking for the whole class list
resolved to zero nodes. That does not fail loudly; it times out, and CI spent
90 s on it.

Match the semantic part instead, with `contains(@class, …)`:

```xpath
//span[contains(@class,"icon-delete") and contains(@class,"cursor-pointer")]
```

The icon class says what the control does and `cursor-pointer` says it is
clickable; neither is a spacing decision, so neither moves when the layout does.
`locator/CoreLocators.ts`, `pages/settings/TagsPage.ts` and the webhook specs
hold the pattern to copy.

## Visual gates

Two screenshots gates exist outside the 15-shard e2e config; neither is discovered by
`playwright.config.ts`.

- **Component gate (CI, data-free):** `npm run vr:components` compares 8 PNGs (4 Ui kit surfaces ×
  light/dark, fixed 1280px width, Arabic RTL) from `visual/components/fixture.html` against the
  `visual-components-baseline` artifact produced by `.github/workflows/visual.yml` on `main`.
  `npm run vr:components:baseline` writes them locally. The harness loads only the built
  `public/sijilna-ui/build/ui.css` and vendored fonts through an in-process route — no PHP, MySQL,
  server, login or demo data. Baselines are gitignored under `visual/components/baselines/`.
  Run `make assets` first when the built CSS is absent.
- **Whole-page harness (operator-run):** `npm run vr:baseline` captures the 70 cells (13 surfaces ×
  widths 360/768/1440 × light/dark, Arabic RTL) against a demo-seeded instance with a signed-in
  administrator; `npm run vr:compare` compares; `npm run vr:coverage` checks the local set against
  `visual/inventory.json` and names the missing `baselines/` directory (run `npm run vr:baseline`)
  rather than silently passing. The whole-page PNGs are no longer committed — the set was 4.9 MB
  and took 10 recapture commits in 7 days, so it lives as an operator artifact, not git churn.
  Determinism and thresholds are recorded in `tests/e2e-pw/visual/README.md`.

When a UI change alters a kit primitive on purpose, the `main` push produces a new artifact; a pull
request compares against the latest successful `main` run. Do not weaken or skip the comparison to
make a PR green; fix the CSS or accept the new baseline through a `main` run.

## The e2e suite in CI

CI installs from scratch (`php artisan sijilna:install --skip-env-check
--skip-admin-creation`), so the Playwright DB is an EMPTY install: only the
placeholder admin `admin@example.com` / `admin123` and default seeds — no leads,
persons, quotes, mail or demo data. Specs must create the records they assert on
through the real admin endpoints (`tests/e2e-pw/utils/seeding.ts`
`AdminSeeder`) and never depend on demo data.

The rebuilt Twenty-clone admin renders tables/islands client-side: assert the
rendered DOM after hydration (`.t-datagrid` rows, `[data-sijilna-island=...]`),
never record text in a raw HTML response body. `SijilnaRecordTable` restores a
persisted search from localStorage key `datagrids`; tests needing an unfiltered
table clear `datagrids` and `datagrid_column_visibility` before load. After
island mutations use rebuilt selectors (e.g. `.t-mail-thread__body`, subject
rows for mail mass actions, `getByRole('row')`) and wait for debounced XHR (e.g.
`products/search`) before asserting a success flash.

Local CI-parity e2e run: in a scratch worktree with its OWN copied `.env` (never
run `sijilna:install` in the main checkout — it calls `key:generate` and rotates
`APP_KEY`), copy `vendor/` and `packages/Webkul/Admin/node_modules/` (never
symlink), run `composer dump-autoload`, create a scratch DB, run `DB_DATABASE=<scratch>
php artisan sijilna:install --skip-env-check --skip-admin-creation
--target-database=<scratch> --no-interaction`, serve on a free port, then run
`npx playwright test --config=tests/e2e-pw/playwright.config.ts` from
`packages/Webkul/Admin` with `BASE_URL`, `APP_URL` and `DB_DATABASE` exported
(`E2E_ADMIN_EMAIL`/`E2E_ADMIN_PASSWORD` default to the seeded placeholder
admin). Remove the worktree, stop the server and drop the scratch DB after.

## The double-env pin

`phpunit.xml` pins the test environment. **Every key appears twice**, once as `<env>` and once as
`<server>`, both with `force="true"`, and `PhpunitPinParityTest` fails when the name sets differ,
a value disagrees or a pin is not forced. The test connection is pinned to `sijilna_test`:

```xml
<env    name="DB_DATABASE" value="sijilna_test" force="true" />
<server name="DB_DATABASE" value="sijilna_test" force="true" />
```

`<env>` sets the process environment and `$_ENV`; `<server>` sets `$_SERVER`.
Laravel's dotenv repository reads `$_SERVER` first, so with `<env>` alone an
inherited `DB_DATABASE=sijilna` still won and `RefreshDatabase` would have run
`migrate:fresh` against the **live** database. `force="true"` stops PHPUnit
deferring to an already-set variable, so the pin is not overridable from the
shell — change it by editing `phpunit.xml`. There is deliberately no
`DB_PASSWORD` or `DB_USERNAME` in the pin; those still come from `.env`.

A second checkout must edit its **own** `phpunit.xml`, or its tests run against
the first install's test database.

## Creating the test database

`scripts/prepare-test-db.sh` is the single provisioning path. It needs a privileged MySQL user:
as `root` with `DB_ROOT_PASSWORD` from `.env` on this machine, or as the application user itself
where that user is root (the CI service container sets `DB_USERNAME=root`/`DB_PASSWORD=root` and a
matching `DB_ROOT_PASSWORD`). Creation runs over PDO, which behaves the same on a CI runner and
locally; only if every PDO attempt fails does it fall back to `docker exec` into the MySQL
container. No host `mysql` client is required, and when no route works the script exits non-zero
naming what is missing.

The suite uses `DatabaseTransactions` against a migrated, patched, seeded baseline — the schema,
data patches and seed data a fresh install has, administrator row included (`UserSeeder` inserts
admin id=1, and `sijilna_test.users` holds exactly that row) — which is why both `make test-db` and
`make test` migrate, run the data patches and seed before running.

Bypassing the Makefile with a bare `php artisan test` is safe but not loud:
Laravel's `migrate --force` creates a missing MySQL database itself, so the
suite silently creates `sijilna_test` rather than falling back to `sijilna`.

## The tracked cache file

`.phpunit.cache/test-results` is **tracked by git** and rewritten by every test
run (Pest's `cacheDirectory` setting). A clean `make test` therefore always
leaves the working tree dirty. Expect it, do not "fix" it, and do not include it
in a commit. See [../errors/lands-from-experience.md](../errors/lands-from-experience.md).

## Related

- Live vs test database → [../operations/database.md](../operations/database.md)
- What the grids render, and therefore what a spec asserts → [datagrid-column-seam.md](datagrid-column-seam.md)
- A test asserting "today" must take the zone from the app → [../operations/app-timezone.md](../operations/app-timezone.md)
- Pest conventions → `.github/skills/pest-testing/SKILL.md`
