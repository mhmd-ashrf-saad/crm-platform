# Wave 2 — manual UAT scenarios

One line: what Wave 2 changed, proven by hand on a local checkout in about 30 minutes, with every
step telling you what to click, what you must see, and what a failure looks like.

> **Status:** written from the merged code on `main` at `250fbc7f`. **No scenario has been executed
> by you yet** — the results table at the end is blank on purpose and is the deliverable. Report
> results back by scenario ID (`W2-S1`, `W2-S2`, …), not by description.
>
> **Revised after the first pass.** S8 and S9 as first written were wrong, and the first pass found
> three real defects. See [Findings raised by this pass](#findings-raised-by-this-pass) and the note
> inside each corrected scenario.
>
> **Not in this wave:** four commits landed after the pinned commit and get **no scenario** here —
> `af71fbb8` (`crm-1tj`, ACL route→key), `384023c9` (`crm-bsh`, the flatpickr dark theme no longer
> loads from a CDN), `b55f7f00` (`crm-w59`, English PDF Arabic shaping, **partial**: it does not
> claim full coverage), and `4dfc42fa` (`crm-466`, WebForm lockfile plus a bundle-URL guard). Read
> them with `git log` before signing the wave off.
>
> **Landed since the first pass, and now covered:** `crm-o62` (import dry run) and `crm-1ra`
> (dependency advisories) are both **closed and merged into `main`**. W2-S12 and W2-S13 below are
> their scenarios.
>
> **Companions:** [wave-1-test-scenarios.md](wave-1-test-scenarios.md) (the mass-delete half of the
> same finding), [../ops/security-review.md](../ops/security-review.md) finding F11.

## What shipped, and which scenario proves it

| Bead | Commit | What changed | Scenarios |
| --- | --- | --- | --- |
| `crm-hb1` | `f90bc2f3` | Grid export gets a permission of its own. Six client-data grids (leads, persons, organizations, quotes, products, activities) refuse an export from a role that does not hold that module's `<module>.export` key. Calls the 401 at the point export is actually dispatched, because export is `?export=1` on the grid's own URL, not a route | W2-S1 … W2-S8 |
| `crm-rkf` | `219575eb` | The web installer's own `migrate:fresh` now refuses to wipe a database that reports `installation.completed` or holds administrator rows, and returns 409 with a readable message instead of wiping | W2-S9, W2-S10 |
| `crm-614` | `4e7267c5` | `config/database.php` no longer names the PHP 8.5-deprecated `PDO::MYSQL_ATTR_SSL_CA`. No user-facing behaviour — it exists so the suite reports pass/fail instead of 290 "deprecated" lines | none (W2-S1 is the smoke test) |
| `crm-o62` | `c8e20fa9` | Import gets a dry run: additive `dry_run_summary` and `dry_run_at` columns on `imports`, `Import::dryRun()` with a per-importer `dryRun()` on Leads, Persons and Products, one new route (`admin.settings.data_transfer.imports.dry_run`) and a panel reporting what a real import would create, update and skip — without writing anything | W2-S12 |
| `crm-1ra` | `8f1b6a66` | Composer dependency advisories cleared; `composer audit` reports none | W2-S13 |

Pre-existing behaviour these scenarios must not disturb: an administrator (`permission_type = all`)
never consults the permission list, so every export keeps working for them.

## Before you start

### 0. What is already running, and what was done for you

- **Server:** `http://127.0.0.1:8000`, started with `make serve`. It serves the merged `main` at
  `250fbc7f`. MySQL is the `crm-platform-mysql` container, already running.
- **Data patch applied:** `GrantExportPermissionsToCustomRolesPatch` (the data moved out of the
  schema-only `2026_11_29_000000_grant_export_permissions_to_custom_roles` migration) was run
  against the local `sijilna` database through `php artisan sijilna:data-patches` (it was the only
  pending data patch).
- **Two accounts exist for this UAT** (password for both is given to you in the session that
  delivered this file — treat it as throwaway, local, and never reuse it anywhere):

  | Account | Role | Use |
  | --- | --- | --- |
  | `uat@sijilna.test` | Administrator (`all`) | W2-S1, S2, S8, S9, S12 |
  | `uat-viewer@sijilna.test` | `UAT Viewer` (custom) | W2-S3 … W2-S7 |

  The `UAT Viewer` role starts with `leads`, `leads.view`, `leads.export` — that is, exports leads
  and nothing else.

> **Never run any of these as a test:** `migrate:fresh`, `db:wipe`, `make db-reset`, deleting
> `storage/installed`, or anything from `deploy/`. Every scenario below is read-only against the
> data except where it explicitly says "toggle the permission", which only edits a role row.

### 1. How to read a scenario

Each one states **Do**, **Must see**, and **Failure looks like**. If a step's result does not match
"must see", stop and report the scenario ID with a screenshot rather than continuing — a later
scenario inheriting a half-broken role produces a misleading pass.

---

## The scenarios

### W2-S1 — the app serves the merged code (smoke)

**Do:** open `http://127.0.0.1:8000/admin/login` and sign in as `uat@sijilna.test`.

**Must see:** the login page is branded Sijilna, sign-in lands on the dashboard, and the dashboard
renders recent activity rather than empty panels.

**Failure looks like:** a 500 page, a redirect loop, an unstyled page (a Vite build problem), or a
dashboard that renders with no data.

---

### W2-S2 — an administrator can still export (regression guard)

**Do:** go to **Leads**, open the **Export** button, choose **CSV**, confirm.

**Must see:** a file downloads. Opened in a spreadsheet it has a header row with Arabic column names
(Subject, Source, Sales Value, …) and 27 lead rows.

**Failure looks like:** a 401, an empty file, or a flash message. This is the scenario that proves
`crm-hb1` did not lock the administrator out — it is the single most important regression check in
this wave.

**Already verified on your behalf** (so a failure here is a surprise, not the expected state):
`/admin/leads?export=1&format=csv` returned `200`, `Content-Type: text/csv`, 6,486 bytes with Arabic
headers, as the `all` role.

---

### W2-S3 — the export permissions appear in the role matrix

**Do:** as `uat@sijilna.test`, go to **Settings → Roles → UAT Viewer → Edit**.

**Must see:** under each of Leads, Quotes, Products, Activities, Persons and Organizations there is a
**تصدير** (Export) checkbox, and for Leads it is **ticked** (the role was seeded with `leads.export`).

**Failure looks like:** the checkboxes are missing (the ACL config did not load), they render with a
blank label, or **Leads → تصدير** is unticked (the migration or the seed did not apply).

**Already verified on your behalf:** the role-create page embeds all six keys
(`leads.export`, `quotes.export`, `products.export`, `activities.export`,
`contacts.persons.export`, `contacts.organizations.export`), each labelled `تصدير`.

---

### W2-S4 — a role without the export permission is refused, and the grid still opens

**Do:**
1. Still on **UAT Viewer → Edit**, **untick** Leads → **تصدير**, save.
2. Sign out, sign in as `uat-viewer@sijilna.test`, go to **Leads**.

**Must see:** the leads grid opens normally with its 27 rows — losing export must not cost the role
its ability to read. Clicking **Export → CSV → Confirm** produces an error flash and **no file**.

**Failure looks like:** the grid itself returns 401 (over-tightening — a real regression), or the CSV
downloads anyway (the guard is not wired to the grid you think it is).

**Known rough edge — expected, already filed as a bead, not a failure of this scenario:** the Export
button is still **visible** to this role, and the error flash may show a blank or "undefined" message
instead of the server's text, because the export request asks for a blob response. Both are `crm-*`
follow-up work, not this wave's scope. Record what you actually saw.

---

### W2-S5 — the refusal cannot be bypassed by calling the URL directly

**Do:** while signed in as `uat-viewer@sijilna.test`, paste this into the browser's address bar:

```text
http://127.0.0.1:8000/admin/leads?export=1&format=csv
```

**Must see:** you do **not** get a CSV. The console/network tab shows the request answered with
**401**.

**Failure looks like:** a file downloads. That would mean the guard only hides the button and does not
enforce the request — the exact failure mode finding F11 describes.

**Already verified on your behalf** with `["leads","leads.view"]` on the role and no export key:
leads grid `200`, leads export `401`, quotes export `401`, persons export `401`.

---

### W2-S6 — granting the permission makes the export work

**Do:**
1. Sign back in as `uat@sijilna.test`, **Settings → Roles → UAT Viewer → Edit**, tick Leads →
   **تصدير**, save.
2. Sign in as `uat-viewer@sijilna.test`, go to **Leads**, export CSV.

**Must see:** the file downloads with the same Arabic headers and 27 rows as W2-S2. No sign-out and
sign-in is needed for the *permission* to take effect only after a fresh login — if it still refuses,
sign out and back in once before calling it a failure.

**Failure looks like:** still a 401 after re-login (the permission save did not persist), or a file
with the wrong encoding.

**Already verified on your behalf:** with `leads.export` added, leads export returned `200` and
`text/csv`.

---

### W2-S7 — the permission is per module, not global

**Do:** as `uat-viewer@sijilna.test` (which holds **only** `leads.export`), try each of these URLs:

```text
http://127.0.0.1:8000/admin/quotes?export=1&format=csv
http://127.0.0.1:8000/admin/contacts/persons?export=1&format=csv
```

**Must see:** both are **401**. The leads export from W2-S6 keeps working.

**Failure looks like:** either file downloads. That would mean one export key unlocks every module,
which is the difference between a per-module permission and a global one.

**Already verified on your behalf:** with only `leads.export` held, quotes and persons both returned
`401` with `application/json`, while leads returned `200` `text/csv`.

---

### W2-S8 — an export permission does not grant read access

> **Corrected.** As first written this scenario told you to untick the Leads module while leaving
> `تصدير` ticked. **The UI cannot produce that state**: unticking a parent clears its children, so the
> save is refused with *حقل permissions مطلوب عندما تكون قيمة permission type مساوية custom* — a
> `required_if:permission_type,custom` rule at
> `packages/Webkul/Admin/src/Http/Controllers/Settings/RoleController.php:139`. That refusal is itself a
> defect and is filed as **`crm-dhg`**; it is not a failure of `crm-hb1`. The property is checked at the
> database level instead, because that is the only place the state can exist.

**Do:** from the repository root, while signed in nowhere in particular:

```bash
# 1. give the role the export key and nothing else
php artisan tinker --execute='$r = Webkul\User\Models\Role::find(2); $r->permissions = ["leads.export"]; $r->save(); echo json_encode($r->fresh()->permissions), "\n";'
```

Then, signed in as `uat-viewer@sijilna.test`, request both URLs:

```text
http://127.0.0.1:8000/admin/leads
http://127.0.0.1:8000/admin/leads?export=1&format=csv
```

Finally restore the role:

```bash
php artisan tinker --execute='$r = Webkul\User\Models\Role::find(2); $r->permissions = ["leads","leads.view","leads.export"]; $r->save(); echo json_encode($r->fresh()->permissions), "\n";'
```

**Must see:** step 1 prints `["leads.export"]`; **both** requests are refused with **401**; the restore
prints `["leads","leads.view","leads.export"]`.

**Failure looks like:** the grid returns 200. That would mean the export key substitutes for the module
key, which is the trap `crm-hb1`'s commit message warns about (ACL route names must not sit inside the
`admin.*` tree).

**Already verified on your behalf:** exactly `["leads.export"]` → grid `401`, export `401`.

---

### W2-S9 — a settings grid still exports, unaffected by the new guard

> **Corrected.** As first written this scenario told you to click an Export button on a settings grid.
> **There is no such button.** Only Leads and Persons render `<x-admin::datagrid.export>`; all 25 grid
> routes answer `?export=1` server-side but the other 23 have no button. So the guard's default is
> checked by URL, which is also the surface a forged request would use.

**Do:** as `uat@sijilna.test`, request these three URLs directly (a browser tab is fine):

```text
http://127.0.0.1:8000/admin/settings/users?export=1&format=csv
http://127.0.0.1:8000/admin/settings/attributes?export=1&format=csv
http://127.0.0.1:8000/admin/settings/roles?export=1&format=csv
```

**Must see:** each downloads a CSV.

**Failure looks like:** a 401 or an HTML page. That would mean the default (`getExportPermissionKey()`
returning `null`) is not actually defaulting, and every settings grid in the product is now broken.

**Already verified on your behalf:** all three returned `200` with `Content-Type: text/csv`.

---

### W2-S10 — the installer refuses to wipe an installed database

This one is deliberately **read-only**: it asks the fence what it would do rather than letting it do
anything. There is no browser path to prove it on an installed instance, because the installer is
already closed (that is the point of the fence, and the reason it exists is a deploy that lost the
marker file). Do **not** delete `storage/installed` to "get to the wizard" — that is the disaster
scenario, on your own dev database.

**Do:** from the repository root:

```bash
php artisan tinker --execute='$dm = app(Webkul\Installer\Helpers\DatabaseManager::class); echo var_export($dm->destructiveMigrationProblem(), true), "\n", var_export($dm->destructiveMigrationProblem(true), true), "\n";'
```

**Must see:** a refusal string naming the **`sijilna`** database and saying nothing has been migrated,
followed by `NULL` (the second call is the explicit `--discard-existing-data` opt-in, and only then is
the fence silent):

```text
'Refusing to wipe "sijilna": it already holds an installed application (administrator rows present). Nothing has been migrated. Pass --discard-existing-data only if that data is disposable.'
NULL
```

**Failure looks like:** the first call returns `NULL`, meaning the fence would let the wipe through
against a database with 15 users in it.

**Already verified on your behalf** against the local `sijilna` database: exactly the output above.

---

### W2-S11 — the two engine-level fences agree, and the automated proof still passes

**Do:** from the repository root:

```bash
php artisan test --compact tests/Feature/Security/InstallerWebMigrationFenceTest.php
php artisan test --compact tests/Feature/Security/ExportPermissionTest.php
```

**Must see:** both suites pass, and the second one is the one that pins the 401/no-payload behaviour
across all six grids (its own cases do what W2-S4…S7 do to the UI, without a browser).

**Failure looks like:** any failure, or a suite that reports every test as "deprecated" — the second
would mean `crm-614` regressed.

---

### W2-S12 — an import dry run reports what would change, and writes nothing

This is the scenario `crm-o62` exists for. It creates one import record and no entity rows; delete
that record from the grid when you are done with it.

**Do:**
1. From the repository root, count what the database holds right now:

```bash
php artisan tinker --execute='echo "leads=", Webkul\Lead\Models\Lead::count(), "\n";'
```

2. As `uat@sijilna.test`, go to **Settings → Data Transfer → Imports → Create**. Type **Leads**,
   upload the CSV you exported in W2-S2 (which has 27 lead rows), leave **Action** on `append` and
   **Process in Queue** off, and save.
3. You land on the import screen in state `pending`, with a **Validate** button. Click **Dry Run**
   (`تشغيل تجريبي`) **before** validating.

**Must see:** an error flash reading *Run the validation first, then the dry run.*, and no counts.
The endpoint serves `GET /admin/settings/data-transfer/imports/dry-run/{id}` and refuses anything
that has not been validated.

4. Click **Validate** and wait for the green *validated* panel reporting 27 valid rows and 0 errors.
5. Click **Dry Run** again.

**Must see:** a success flash *Dry run completed. Nothing was written.*, and a bordered panel whose
first line is *Dry run only — nothing was written. These are the records a real import would
change.*, listing **Records That Would Be Created: 27**, **Records That Would Be Updated: 0** and
**Rows That Would Be Skipped: 0**. A **Records That Would Be Deleted** line appears only for a
delete import.

6. Count again, and read what the import row persisted:

```bash
php artisan tinker --execute='echo "leads=", Webkul\Lead\Models\Lead::count(), "\n"; $i = Webkul\DataTransfer\Models\Import::latest("id")->first(); echo json_encode($i->dry_run_summary), " | ", $i->dry_run_at, " | ", $i->state, "\n";'
```

**Must see:** the lead count is **unchanged** — still the number step 1 printed — and the row now
holds a `dry_run_summary` carrying `created`, `updated` and `skipped`, a non-null `dry_run_at`, and a
`state` still at `validated`. A dry run must not advance the import.

7. Click **Dry Run** a third time, or reload
   `http://127.0.0.1:8000/admin/settings/data-transfer/imports/dry-run/{id}` directly (it answers
   JSON: `{"summary": …, "import": …}`).

**Must see:** identical counts. A dry run reports against what is stored, so running it twice cannot
report fewer creates than the first run.

**Failure looks like:** the count in step 6 doubled (the dry run wrote an import's worth of records —
the one thing this bead promises it cannot do), the panel is missing or shows blank numbers, the
second and first runs disagree, the import advanced out of `validated` after a dry run, or the
endpoint answers 500. A 400 on an un-validated import is the guard working, not a failure.

**The automated proof behind it:**

```bash
php artisan test --compact tests/Feature/Settings/DataTransfer/DryRunTest.php
```

It snapshots the entity tables before and after a dry run and cross-checks a real run's counts
against the dry run's. If the browser says PASS and this suite fails, the suite is right.

---

### W2-S13 — no Composer dependency advisories

> **This is a command check, not a screen check.** Nothing in the admin UI shows it. Do not go
> looking for a page — there is none.

**Do:** from the repository root:

```bash
composer audit
```

**Must see:** exit code 0, and exactly this line:

```text
No security vulnerability advisories found.
```

**Already verified on your behalf:** that is the command's output on this checkout today.

**Failure looks like:** any advisory block (a package name with an advisory ID, a CVE and a
severity), or a non-zero exit code — `composer audit` exits non-zero when it finds one, so a scripted
check is safe to rely on. If the command instead fails because it cannot reach Packagist, record the
message as **BLOCKED** and re-run with network access; that is not a FAIL of this scenario.

**Scope, so the green is not over-read:** it audits the installed Composer packages against
Packagist's advisory database. It says nothing about the npm/Vite assets, and nothing about whether
the code in this wave works.

---

## Optional, only if you want to see the data patch's promise hold

The patch exists so an existing `custom` role that could already export does not lose that ability
silently. The schema migration's `up()` is empty, and `sijilna:data-patches` records the patch, so
this is the way to watch it work without `--force` re-running every patch. It edits a role row and
nothing else.

```bash
# 1. take the export key away from UAT Viewer by hand
php artisan tinker --execute='$r = Webkul\User\Models\Role::find(2); $r->permissions = ["leads","leads.view"]; $r->save(); echo json_encode($r->fresh()->permissions), "\n";'

# 2. apply the patch twice (or run: php artisan sijilna:data-patches --force)
php artisan tinker --execute='$p = new Webkul\User\DataPatches\GrantExportPermissionsToCustomRolesPatch(); $p->apply(); $p->apply(); echo json_encode(Webkul\User\Models\Role::find(2)->permissions), "\n";'
```

**Must see:** step 1 prints `["leads","leads.view"]`; step 2 prints
`["leads","leads.view","leads.export"]` even though `apply()` ran twice (idempotent).

**Already verified on your behalf:** exactly those two outputs.

---

## Findings raised by this pass

Three defects were found while preparing and correcting this document. They are real and filed; they are
**not** failures of the two beads under test.

| Bead | Priority | What it is | Where it showed up |
| --- | --- | --- | --- |
| `crm-bsh` | P2 | Dark mode builds a `<link>` to `https://npmcdn.com/flatpickr/dist/themes/dark.css` at runtime (`Admin/src/Resources/assets/js/plugins/flatpickr.js:42`, duplicated in the WebForm package at `:19`), so the date picker hangs on any instance that cannot reach the CDN — and it is a third-party unpinned asset on an authenticated page | the dark-mode page you were on when you reported it. **Fixed** in `384023c9` (merged, reviewed cross-family): the theme is compiled into the bundle, no request leaves the instance. Do not re-file it; the dark-mode toggle itself is still worth a click. |
| `crm-dhg` | P3 | Unticking a parent in the role form silently discards a ticked child, then fails with an untranslated `required_if` message containing `permissions`, `permission type` and `custom` in English inside Arabic | W2-S8, first pass |
| `crm-xea` | P3 | The Export button is still shown to a role without the export key, and the refusal may flash a blank message because the request asks for a blob | W2-S4 (known rough edge) |

## Results

Fill this in and send it back. `PASS`, `FAIL`, or `BLOCKED` per row; one line of evidence (what you
saw, or a screenshot name).

| ID | Scenario | Result | Notes / evidence |
| --- | --- | --- | --- |
| W2-S1 | app serves the merged code | | |
| W2-S2 | administrator can still export | | |
| W2-S3 | export permissions in the role matrix | | |
| W2-S4 | refused without the key, grid still opens | | |
| W2-S5 | URL cannot bypass the refusal | | |
| W2-S6 | granted permission exports | | |
| W2-S7 | permission is per module | | |
| W2-S8 | export does not grant read | | |
| W2-S9 | settings grid unaffected | | |
| W2-S10 | installer fence refuses a wipe | | |
| W2-S11 | automated proofs still pass | | |
| W2-S12 | import dry run reports and writes nothing | | |
| W2-S13 | no Composer dependency advisories | | |

## Cleanup after UAT

The two UAT accounts and the `UAT Viewer` role are throwaway. Leaving them costs nothing on a local
checkout, but do not carry them into a demo dataset. To remove them:

```bash
php artisan tinker --execute='Webkul\User\Models\User::whereIn("email", ["uat@sijilna.test","uat-viewer@sijilna.test"])->delete(); Webkul\User\Models\Role::where("name","UAT Viewer")->delete(); echo "removed\n";'
```
