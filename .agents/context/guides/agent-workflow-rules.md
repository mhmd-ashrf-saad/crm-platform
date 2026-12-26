<!-- Context: guides/agent-workflow-rules.md | Priority: critical | Version: 1.5 | Updated: 2026-12-26 -->

# Agent Workflow Rules

Rules that exist because breaking them already caused damage on this checkout.

## One writer at a time

There is **one working tree**. Two agents editing it concurrently have
overwritten each other's work multiple times. Serialize on this directory, or
give parallel lanes separate worktrees or strictly disjoint paths. "Different
files" is not enough when both writers also run migrations, builds or `pint`.

## Beads

`bd` works here with **no flags**. The configuration is fragile and
non-obvious — all three must hold:

- `git config --local beads.role` is `maintainer`.
- `~/.beads` is a symlink to `/home/mohamed/.local/share/beads/crm-platform`
  (the same store `.beads` points at).
- `.beads/config.yaml` contains **no `repos:` block** (all examples commented).

**Never run a bare `bd init`.** It restores `beads.role=contributor`, re-adds a
read-only planning repo and appends to `.gitignore`; every issue mutation then
fails with `embeddeddolt: store is read-only`, which reads like a disk fault. If re-initialising is genuinely
required:

```bash
bd init --non-interactive --prefix crm --role maintainer --skip-agents --skip-hooks
```

then restore `.gitignore` from `HEAD` and delete the `repos:` block.

Use `bd` for durable project work, not markdown TODO files. Do not use
`bd edit` (interactive); use `bd update` flags.

## Hard rules

- **Never** run `migrate:fresh`, `db:wipe` or `migrate --force` by hand against
  the live database. Use `make db-reset`, whose confirmation must name the
  database it destroys (`CONFIRM=sijilna`) and which also requires
  `SIJILNA_ADMIN_EMAIL` and `SIJILNA_ADMIN_PASSWORD`, refusing before it destroys
  anything when either is missing. It refuses while
  `bootstrap/cache/config.php` exists (a cached config makes artisan read a
  different database name than the guards do) and it ends fully installed, with
  the administrator recreated. See
  [../operations/database.md](../operations/database.md).
- **Never** test the `db-reset` guard against the live database. `APP_ENV` is
  read from `.env` only, so setting `APP_ENV=production` in the environment does
  not make it refuse — an instance whose `.env` says `local` is still wiped.
  Test against a scratch database (`sijilna_scratch_*`).
- **Never** run `docker volume prune` or `docker system prune`.
- **Never** edit a core file by accident. The never-modify rule was retired on
  2026-11-01 and the `upstream` remote on 2026-12-19, so no upstream merge
  constrains design — a deliberate edit under `packages/Webkul/**` is allowed:
  prefer overrides for branding, and record the edit as a
  `changes/<bead>.core.md` fragment folded into
  [rebrand-boundary.md](rebrand-boundary.md) by `make changes`.
- **Never** commit `.env` or any credential. A credential has already been
  hardcoded in a committable script once.
- **Never** use `pkill -f 'php artisan serve'`; it is unanchored and killed the
  shell that ran it. Use `make stop`.
- **Never** "fix" permissions or line endings on this NTFS mount; see
  [../operations/environment-and-deployment.md](../operations/environment-and-deployment.md).
- **Never** push to `main` to "see if CI passes". A green push auto-tags
  `deploy-<sha7>` and the homelab deploys it within three minutes, so a push is
  a production deploy, not a save. Have both local gates green first — see
  [../operations/deployment-homelab.md](../operations/deployment-homelab.md).
- **Never** run the installer (`sijilna:install`) against an instance holding
  data — it runs `migrate:fresh` and rotates `APP_KEY`.
- **Never** run artisan as root in a container. On the homelab that leaves
  root-owned directories under `storage/` and then every uid-33 artisan command
  fails; see
  [../errors/artisan-as-root-breaks-storage.md](../errors/artisan-as-root-breaks-storage.md).

## Search before grep

This checkout is codegraph-indexed. Refresh the index, then ask the graph before
reading files or grepping: it returns verbatim source plus the blast radius in one
call. The sync command, the pinned version and the surfaces it cannot answer for
(`Makefile` targets, `scripts/*.sh`, config) live in
[codegraph-index.md](codegraph-index.md).

## How to prove work

"It should work" has repeatedly been wrong here. Every claim in a handoff must
be reproducible by a command:

- HTTP status, not assumption:
  `curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8000/admin/login`
- Log in for real when the change touches auth or the admin UI; a rendered page
  is not a working session.
- Run the suite the way CI runs it: `vendor/bin/pest --parallel` (including the
  locale parity and coverage gate, `tests/Feature/Lang/LocaleParityTest.php`).
  `make test` alone is sequential and has shipped red CI repeatedly — see
  [testing.md](testing.md).
- Count rows, not just tables: `make db-shell` then `SELECT COUNT(*) FROM users;`
- `make status` bundles the HTTP, table-count and container checks.

## Rule → check map

Every statically checkable architecture rule has a check that runs in CI, so
review verifies rather than hunts; rules without one are recorded below. Add
the check beside its rule.

| Rule | Check | Runs in |
| --- | --- | --- |
| Static translation keys resolve in the English catalogue | `tests/Feature/Lang/LocaleParityTest.php` (four Webkul packages), `tests/Feature/Architecture/LocaleKeyUsageTest.php` (routes, app, packages/Sijilna and every other shipped PHP/Blade) | `ci.yml` Pest |
| No runtime `env()` outside configuration files | `tests/Feature/Architecture/NoRuntimeEnvOutsideConfigTest.php`; targeted `tests/Feature/ConfigCacheSafeEnvTest.php` | `ci.yml` Pest |
| No repository, model or relationship query in Blade | `tests/Feature/Admin/BladeViewDataTest.php` | `ci.yml` Pest |
| Authorized scope goes through `Bouncer::constrain()` | `tests/Feature/Architecture/AuthorizedScopeGuardTest.php` | `ci.yml` Pest |
| PHP 8.3 syntax (no PHP 8.4-only new-expression dereference) | `tests/Feature/Architecture/Php83SyntaxTest.php`, `php -l` sweep | `ci.yml` PHP 8.3 job |
| `phpunit.xml` env/server pins agree and force the test database | `tests/Feature/Architecture/PhpunitPinParityTest.php` | `ci.yml` Pest |
| Package manifests match PSR-4, providers and cross-package requires | `tests/Feature/Architecture/PackageBoundariesTest.php` | `ci.yml` Pest |
| Every change ships a fragment that assembles | `tests/Feature/Architecture/ChangeFragmentTest.php`, `php scripts/assemble-changes.php --check` | `ci.yml`, `fragments.yml` |
| Generated tokens are current | `make tokens-check` | `ci.yml` |
| Built assets exist and are untracked | Verify Built Assets Are Untracked step | `ci.yml` |
| Design tokens stay inside the recorded baseline | `tests/Feature/DesignTokenGuardTest.php` | `ci.yml` Pest |
| No fixed sleeps, text locators or brittle selectors in e2e | `node scripts/lint-e2e-selectors.mjs` (`make e2e-selector-check`) | `admin_playwright_tests.yml` |
| Islands mount before their controls act, dialogs keyboard-trap, fixture passes axe | `visual/components/{island-mount,dialog-keyboard,axe,components}.spec.ts` | `visual.yml` |
| Shared agent skills stay consistent with their symlinks | `bash bin/validate-skills.sh` | `skills-consistency.yml` |

Not statically checked: the island label-prop contract (a Vue island reading
`labels.key` while the supplying PHP array spells it differently, as in
`crm-d7g2`) has no reliable seam; `tests/Feature/KeyboardAccessibilityTest.php`
pins the detach label at its two views. PHPStan/Larastan is not adopted in this
round; the static-analysis debt has no baseline and is recorded as not taken.

## Tooling gates on your own writing

`pi-clean-comments` runs in `gate` mode with `threshold: 2` and no agent bypass.
A subagent cannot author a block comment longer than two lines: it is stripped on
write, silently, so the edit looks applied and the rationale is gone. Write the
one-line version. To restore a longer comment that already exists, copy it out of
the base commit rather than retyping it.

## Related

- Environment and mount caveats → [../operations/environment-and-deployment.md](../operations/environment-and-deployment.md)
- Testing → [testing.md](testing.md)
- Failures behind these rules → [../errors/lands-from-experience.md](../errors/lands-from-experience.md)
