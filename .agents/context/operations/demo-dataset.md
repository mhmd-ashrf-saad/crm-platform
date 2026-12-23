<!-- Context: operations/demo-dataset.md | Priority: high | Version: 1.5 | Updated: 2026-12-23 -->

# Demo dataset

`Database\Seeders\Demo\DemoSeeder` wipes and rebuilds a full Arabic-first demo CRM
for client demos and screenshots. It is **destructive on CRM content**, not on the
operator's login. Run it only on a demo instance.

```bash
php artisan db:seed --class='Database\Seeders\Demo\DemoSeeder' --force
```

Plain `php artisan db:seed` does not seed the demo — `Database\Seeders\DatabaseSeeder`
calls only the installer's seeder.

## The five things an agent must know

1. **The wipe is wholesale, not row-scoped.** Leads, contacts, organizations,
   products, quotes, activities, tags, web forms, campaigns, emails and their pivots
   are emptied *entirely* — including rows a colleague created. Only `users`
   (reserved `@sijilna.demo` domain), `attribute_values.entity_type`, and two
   name-matched tables are scoped.
2. **The operator's users survive, byte-identical.** Every user not on the reserved
   domain is snapshotted before the run and asserted unchanged afterwards, password
   hash included; the LIKE pattern and `DemoIdentity::isDemoEmail()` are cross-checked
   so they cannot disagree.
3. **Installed reference data is read, never created.** Roles, pipelines, stages,
   sources, types, attributes and the installer's two email templates survive. A fresh
   install with only Administrator gives all three demo users Administrator, and the
   seeder warns; no role at all throws and rolls the wipe back inside its transaction.
4. **Passwords are per run, in a clear-text file bound to one database.** Default
   `/var/tmp/pi-scratch/demo-seed/credentials-<database>.txt`, named from the connection's
   database via `DemoCredentials::provenance()`. A database name that is already
   filename-safe keeps that exact name (`sijilna` → `credentials-sijilna.txt`); a name
   slugging would lose gets the slug plus the first eight hex of `sha1(raw name)`
   (`sijilna$test` → `credentials-sijilna-test-<digest>.txt`), so colliding names stay two
   files. `DEMO_SEED_CREDENTIALS_PATH` overrides the whole path and skips that naming;
   it is read into config when configuration loads, so a cached config ignores a shell
   override until `php artisan config:clear` (or setting it before rebuilding the cache).
   Mode
   `0600`, never committed, deleted after the demo. The header names the connection and
   database; the old global `credentials.txt` (`LEGACY_PATH`) is named by the seeder in a
   warning and never read, trusted or deleted. The seeder also prints the passwords to the
   console.
5. **A rerun is idempotent** — same record set, same links, same quote totals
   (wipe and rebuild share one transaction). Resetting the instance first means
   `make db-reset` with `CONFIRM=<database name>` plus `SIJILNA_ADMIN_EMAIL` and
   `SIJILNA_ADMIN_PASSWORD`; it refuses on a non-`local` `APP_ENV`, a non-loopback
   host, and while `bootstrap/cache/config.php` exists, and it destroys the named
   database with no undo.

**The seeder declares one dashboard setting, insert-only.** The dataset is backdated up to
75 days while the product's default reporting window is one month
(`AbstractReporting::getDefaultStartDate()` falls back to `now()->subMonth()`), so a
freshly seeded instance opened on an empty dashboard. `DemoSeeder::seedDashboardRange()`
now writes `general.settings.dashboard.date_range = 3_months` to `core_config` inside the
seeding transaction, and **only when no such row exists** — an operator's saved range
survives a re-seed, and the product-wide default stays one month for real clients (a
non-demo instance runs no part of this seeder). Presets still override it in both
directions; the run reports what it found or did as `Dashboard default range: …`.

**The credentials file is verified before it exists.** `DemoSeeder::run()` reads each hash
back from `users` and `DemoCredentials::verify()` `Hash::check`s every generated password
against its row — after the transaction commits and before `write()` — so a mismatch
throws naming the account and never the password, and a run that cannot produce a working
login leaves no file. Bead `crm-4ok` (one global file, overwritten by a run against
another database, so every demo login failed) is **fixed in the working tree** by that
plus the database-bound name.

**Do not reach for "reseed" to repair a login.** Read the file named for the database you
are pointed at and check its `# Bound to …` header. If it is missing or does not
authenticate, the two options have different costs: resetting the three demo users'
passwords touches no CRM content but does not rewrite the file, while a reseed rewrites it
and **destroys every CRM content table on that instance**. The consequence of each, and the
verification order, are in [the runbook §4](../../../docs/ops/demo-dataset.md).

## No window reads honestly on this dataset

`DemoSalesSeeder::HISTORY_DAYS = 75` spreads organizations, persons and products
across the whole backdated range, but the money is **clustered at its far end**.
In `DemoFixtures::leads()`, won deals carry `created_days_ago` of 60, 66, 70 and
74; lost deals 58, 64 and 68. Quotes are recent by contrast —
`DemoFixtures::quotes()` reaches back only to 40 days.

The revenue cards filter on `leads.created_at` (see
[../errors/dashboard-kpi-percentages.md](../errors/dashboard-kpi-percentages.md)),
so those created dates, not the `closed_days_ago` ones, decide what a window
shows. The result: a window shorter than the funnel gives a zero baseline on some
cards and a real one on others, and a window wider than the dataset gives a zero
baseline on all of them.

Measured on the homelab on 2026-12-04, straight off
`/admin/dashboard/stats?type=…`:

| Window | Won revenue | Lost revenue | Quotations |
| ------ | ----------- | ------------ | ---------- |
| 30 days | `0` vs `45,000` → `−100%` | `0` vs a real previous → `−100%` | real both sides |
| 60 days | `45,000` vs `99,000` → `−54.5%` | `120,000` vs `57,000` → `+110.5%` | `100%` |
| 90 days | every card `100%` | every card `100%` | `100%` |

The 60-day won figures are real on both sides because the boundary day lands
exactly on a won fixture: `DemoSalesSeeder::daysAgo()` returns
`Carbon::today()->subDays(N)`, a midnight timestamp, so a 60-day-old lead sits on
the previous window's upper bound *and* the current window's lower bound, and the
inclusive `whereBetween` counts it twice. **A 60-day `custom` window is the
compromise that makes the money cards honest**; it is still a compromise. Fixing
this properly is seeder work — spread won and lost deals across the whole
`HISTORY_DAYS` range — not a window change.

## A re-seed never restores the dashboard default

`DemoSeeder::seedDashboardRange()` inserts `general.settings.dashboard.date_range
= 3_months` **only when no such row exists**. An operator's saved range, or one a
previous demo set, survives every re-seed in place. Never assume a re-seed undoes
a window change you made earlier; read the `core_config` row, or the seeder's
`Dashboard default range: …` line, before concluding anything about it.

## Seeding the homelab container

Run as **uid 33** with the credentials path pointed into the bind-mounted
`storage/`:

```bash
docker exec -u 33 sijilna-app env \
  DEMO_SEED_CREDENTIALS_PATH=/var/www/html/storage/app/demo-credentials.txt \
  php artisan db:seed --class='Database\Seeders\Demo\DemoSeeder' --force
```

Both parts are load-bearing. The default path is under the container's
`/var/tmp`, which survives neither a container recreate nor an image rebuild, so
a re-seed that writes there hands out credentials nobody can read afterwards.
`storage/` is bind-mounted, so the file outlives both. Because the override is
read at configuration load, clear a cached config (`php artisan config:clear`) or
set the variable before rebuilding the cache, or the container's cached config
ignores it. Running as root instead
leaves root-owned directories the FPM user cannot then write to — see
[../errors/artisan-as-root-breaks-storage.md](../errors/artisan-as-root-breaks-storage.md).

**The credentials file is `email: password`, one space after the colon.** Trim
exactly one leading space; anything else leaves a stray character, and an
untrimmed password fails authentication in a way indistinguishable from a wrong
one.

## Re-seed or just fix the logins

A re-seed **destroys every CRM content table** on that instance. If only the demo
logins are broken, resetting the three demo users' passwords touches no content
but does not rewrite the credentials file; a re-seed rewrites the file and empties
the content. Prefer quoting the as-built counts from the seeder's own report —
leads 27, persons 19, organizations 8, products 12, quotes 10, activities 486 —
over numbers written in prose elsewhere in the repo, which go stale.

## Related

- Operator runbook, counts and the full reset procedure:
  [../../../docs/ops/demo-dataset.md](../../../docs/ops/demo-dataset.md)
- Reset guards and the live/test split: [database.md](database.md),
  `scripts/README.md`
- Install and reinstall: [provisioning.md](provisioning.md)
