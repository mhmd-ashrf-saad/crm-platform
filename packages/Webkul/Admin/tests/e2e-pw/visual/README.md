# Visual-regression harnesses

Two visual gates live under this directory, with different inputs and different owners:

| Harness | What it photographs | Needs | Where baselines live | Who runs it |
| ------- | ------------------- | ----- | -------------------- | ----------- |
| **Component gate** (`components/`) | Ui kit primitives from a static HTML fixture: buttons, fields, select, textarea, card, tag palette, badge, avatar, kbd, datagrid header/rows, record-board column/card, empty state, modal and side-panel chrome | Node + Chromium + the built `public/sijilna-ui/build/ui.css` | **CI artifact**, never committed (`components/baselines/` is gitignored) | GitHub Actions on `main` pushes / pull requests that touch UI; locally on demand |
| **Whole-page harness** (`visual.spec.ts`, `surfaces.ts`, `inventory.spec.ts`) | 70 whole-page/element PNGs across 13 surfaces, 3 widths and 2 colour modes, in Arabic RTL, against a demo-seeded instance | PHP + MySQL + a running `php artisan serve` + a signed-in administrator + `DemoSeeder` data | **Operator's local disk**, never committed (`baselines/` is gitignored) | Operator design review before/after a rebrand change |

Bead: `crm-7qu.2` (whole-page harness), `crm-e2sj.3` (component gate + artifact storage).

## Commands

```bash
# Data-free component gate (the CI gate)
npm run vr:components:baseline   # capture the 8 component baselines locally (writes PNGs)
npm run vr:components            # compare against the baselines; exit 0 only when nothing differs

# Operator-run whole-page design review (needs the demo-seeded instance)
npm run vr:baseline              # regenerate every whole-page baseline
npm run vr:compare               # compare against the local whole-page baselines
npm run vr:coverage              # no browser: every declared cell exists on disk as a real PNG
```

All commands run from the repository root or from `packages/Webkul/Admin` with the matching
`npx playwright test --config=…` invocation. Running from the repository root loads a second copy
of `@playwright/test`; the root scripts `cd packages/Webkul/Admin` for you. Both configs are
separate from `playwright.config.ts`, so the 15-shard e2e workflow neither discovers nor runs
either visual suite.

Useful variations:

```bash
npm run vr:compare -- -g "login|forget-password"          # one surface, or a handful
npm run vr:baseline -- -g "dashboard"
npm run vr:components -- -g "controls|data"               # one component sheet
npm run vr:components:baseline -- -g "overlays"
```

## Component gate: matrix, fixture and threshold

`playwright.components.config.ts` runs `visual/components/components.spec.ts` against
`visual/components/fixture.html`. The spec serves the fixture, `public/sijilna-ui/build/ui.css`, the
vendored font CSS and every font file from the checkout through an in-process Playwright route on a
fake origin (`http://visual.test`): no HTTP listener, no network, no PHP, no database, no login,
no server-side state.

- **Fixed matrix:** 4 surfaces × 2 colour modes × 1 width (`1280px`) × 1 locale (`ar`, RTL) = **8
  baselines**. No responsive sweep; responsive layout is the whole-page harness's job.
- **Surfaces:** `controls` (buttons primary/secondary/tertiary/danger plus disabled/sm/lg, field +
  input, invalid email field with error, select, textarea, disabled input, badges, avatars, kbd),
  `surfaces` (card, 12-tone tag palette sample, empty state), `data` (datagrid toolbar + header cell
  + selected/unselected rows, record-board column + card + empty column), `overlays` (modal header/
  body/footer chrome and side-panel inline chrome).
- **Determinism:** fixtures use static Arabic strings only — no current date, no random values, no
  network calls, no demo data. The fixture stylesheet disables all animations, transitions and the
  caret; the context sets `reducedMotion: "reduce"` and a fixed locale/timezone; the spec waits for
  `document.fonts.ready` and asserts `document.fonts.status === "loaded"`, verifies
  `lang="ar"` / `dir="rtl"` / the `dark` class, takes two byte-identical screenshots before handing
  the frame to `toHaveScreenshot`, and runs with `animations: "disabled"` and `caret: "hide"`.
- **Tolerance:** `threshold: 0`, `maxDiffPixels: 40` — the same slack as the whole-page set
  (0.0032% of the 1280px fixture viewport). The fixture has no charts or wall-clock text; the slack
  only absorbs a hairline anti-aliasing rounding, not layout drift. Proof that it bites: changing a
  kit primitive's CSS (e.g. a button radius or colour) fails the comparison; the deliberate one-pixel
  probe used for the gate proof is recorded in `CHANGELOG.md`.

## Whole-page harness: the matrix

3 widths (360, 768, 1440 px) × 2 colour modes (light, dark) × 13 surfaces: 78 cells at the full
cross-product, **70 baselines** declared by `surfaces.ts` (the sidebar is 1440 only and the mobile
sidebar 360 only, because the rebuilt shell docks the sidebar from 768 px up and the mobile drawer
exists only below it). `inventory.json` and `INVENTORY.md` are the authoritative declarations and
are regenerated from `surfaces.ts` by `inventory.spec.ts`; they stay committed so the matrix is
reviewable.

| Surface | What it is |
| ------- | ---------- |
| `login`, `forget-password`, `reset-password` | the anonymous authentication pages |
| `error-404` | the framework error page |
| `dashboard` | cards and charts, over a pinned 2026-10-01…2026-10-31 window |
| `header`, `sidebar`, `mobile-sidebar` | the chrome: header crop, desktop sidebar crop (1440 only — it is `max-lg:hidden`), mobile sidebar drawer (360 only) |
| `datagrid-listing`, `record-detail`, `drawer` | a listing, a record page, the filter panel (kit modal) |
| `public-web-form` | the public form, at its own `/web-forms/forms/{id}/form.html` URL |
| `modal` | the mega-search modal (Ctrl/⌘ K), open — the panel cropped, see "Determinism" |

The run needs a signed-in administrator and a demo-seeded database (`DemoSeeder`); credentials come
from the suite's configuration (`E2E_ADMIN_EMAIL` / `E2E_ADMIN_PASSWORD`, defaulting to the
installer's `admin@example.com` / `admin123`, which does not exist on a demo-seeded instance — export
the instance's own administrator credentials; they are never written into the repository).

## Storage decision: baselines are CI artifacts, not committed images

The earlier decision for the whole-page set — commit all PNGs under `visual/baselines/` — is
**reversed**. The reason is measured: the set grew to **70 PNGs totalling 4.9 MB**, and in a 7-day
window **10 commits touched baselines** (recaptures for tiny layout/type changes, e.g. `c67ed85df`,
`b21e2c677`), so everyday UI work paid binary churn in every review and clone. The gate also had no
workflow running it: `grep -rn 'playwright.visual.config\|vr:compare' .github/workflows/` returned
nothing, so style regressions were found late or never.

The split now is:

- **Component baselines never enter git.** `components/baselines/` is gitignored. The workflow
  captures the 8 small PNGs on `main`, uploads them as the `visual-components-baseline` artifact,
  and a pull request downloads the latest successful `main` artifact and compares against it.
  An artifact is small, refreshable from a run, and cannot drift as committed binaries. On a
  comparison failure the workflow uploads the actual/diff output for inspection.
- **Whole-page baselines leave git too.** `git rm --cached` removed the 70 PNGs from tracking (they
  remain on disk for local runs) and `visual/baselines/` is gitignored. They are the operator-run
  design-review set: capture with `npm run vr:baseline` against a demo-seeded instance, compare with
  `npm run vr:compare`. `npm run vr:coverage` reads the committed declarations; when no local
  `baselines/` directory exists it prints a clear instruction to run `npm run vr:baseline` instead
  of reporting a silent pass or a wall of anonymous missing files.
- **The locale remains part of the name** (`ar-<slug>-<width>-<mode>.png` for whole-page,
  `ar-<surface>-<mode>.png` for components) so an Arabic and an English capture can never overwrite
  each other.

## Whole-page determinism: what it took

Two consecutive `vr:compare` runs on unchanged code agreed byte-for-byte when the 70 baselines were
captured (the refreshed Twenty-rebuild set passed 70/70; earlier sets passed after the documented
masks and fixes). Getting there needed:

1. **No `fullPage: true` on page surfaces.** The viewport is grown until the document fits, then the
   viewport is captured; `fullPage` resizes the viewport for the shot and ApexCharts re-renders on
   that resize, so the file held a frame of a redrawn chart.
2. **A stability gate:** two consecutive screenshots must be byte-identical before the frame is
   handed to `toHaveScreenshot`, with `caret: "hide"` and `animations: "disabled"` in both.
3. **Deterministic avatars.** `UiAvatar` derives its palette pair from the name hash instead of
   `Math.random()`, so avatar colours are stable and compared rather than masked (`crm-122`).
4. **A pinned dashboard window.** Loading `/admin/dashboard?start=2026-10-01&end=2026-10-31` fixes
   both the server-rendered range control and every widget's figures to that window: the server
   resolves the dates from the query string and embeds them in each dashboard island's config
   (island config and endpoint window pinned by `tests/Feature/DashboardPinnedWindowTest.php`),
   and the widget sends them on its first stats request (exercised by
   `tests/e2e-pw/tests/dashboard-date-range.spec.ts`). Without it every capture is a photograph
   of "today".
5. **The mega-search modal waits for a settled DOM state and is cropped to its panel.** It fills the
   fixed demo term `تجديد`, waits for all six section badges and the active tab's rows, and captures
   the panel at the fixed viewport height instead of a grown full page.
6. **`record-detail` masks its live rotten-days chip** (`maskSelector` on
   `.t-record-person__tags .t-tag-chip--rotten`), whose count advances at day rollover; the rest of
   the page is compared. The rebuilt markup only renders the chip once the first lead has passed the
   pipeline's rotten threshold, so on a freshly seeded demo dataset the selector matches nothing.

The whole-page tolerance is `threshold: 0` and `maxDiffPixels: 40` — 0.003% of a 1440px dashboard —
which absorbs the measured 15–25px chart-height rounding residual. For scale, the deliberate 1px
change in the sensitivity proof moves **11,962** pixels.

## Sensitivity: proof both gates can see change

Whole-page: `VR_SENSITIVITY=<surface>` applies a deliberate 1px padding to `#app` on one surface
immediately before the capture. Against the committed-era `login` baselines it failed all six cells
(`Expected an image 360px by 900px, received 360px by 902px … 11962 pixels`); removing the
perturbation returned `6 passed`.

Component gate: the fixture is served and captured against the built `ui.css`; a deliberate change
to a kit primitive (for example a button background or radius) changes the component pixels and
the comparison exits non-zero. Reverting the change returns exit 0. This is measured in the
`crm-e2sj.3` verification run recorded in `CHANGELOG.md` — the gate is not vacuous.

## CI wiring: `.github/workflows/visual.yml` (node only)

The workflow is **node only**: no PHP, no MySQL, no app server, no login. It builds the Ui kit CSS
and runs Playwright Chromium at the pinned version.

- **`push` to `main`** (path-filtered to UI surfaces: `packages/Sijilna/Ui/**`,
  `packages/Sijilna/Brand/resources/**`, `packages/Webkul/*/src/Resources/**`, tailwind configs,
  package-lock files and the harness/config itself): installs the Ui and Admin dependencies, runs
  the Ui build (`ui.css`), runs `npm run vr:components:baseline`, and uploads
  `packages/Webkul/Admin/tests/e2e-pw/visual/components/baselines/` as the
  `visual-components-baseline` artifact. Actions are pinned by commit SHA like the other workflows.
- **`pull_request` to `main`** with the same path filter: fetches the latest successful `main`
  artifact with `gh run list --workflow=visual.yml --branch=main --status=success --json databaseId`
  and `actions/download-artifact` (`run-id`, `github-token`), then runs `npm run vr:components`.
  On failure it uploads the `test-results/components` actual/diff output as
  `visual-components-diff` for inspection.
- **`workflow_dispatch`**: manual run of the capture/upload path (use it to refresh the baseline
  artifact on demand, mirroring a `main` push).

YAML validity was checked locally; the workflow itself has **not yet run on GitHub** (the first
`main` push that touches the path filter produces the initial artifact, after which PR comparison
has an artifact to download). That is the documented gap until the first pushed run.

## Email templates and PDFs are not screenshots

The rebrand touches mail templates and the dashboard's PDF export, and neither is a browser page, so
they are not in either matrix:

- An email template is rendered through its own preview and its normalised HTML is compared as text.
- A PDF export is compared as extracted text plus page/box geometry, not rasterised pages.

## Known gaps, recorded

- **The mega-search modal baseline is its panel only.** The backdrop dim and blur are asserted by
  `tests/mega-search-modal.spec.ts`; the page behind the modal is the `dashboard` baseline.
- **Arabic only.** Both sets are `ar` (RTL). English baselines do not exist.
- **One dataset for the whole-page set.** Its baselines contain the seeded demo records (27 leads,
  19 persons, 2 web forms); regenerating against a different database produces a different, equally
  valid set — which is why those refreshes are deliberate local operator work, not a CI step. The
  component gate is independent of any dataset.
- **Component gate does not gate whole pages.** The CI gate covers kit primitives at one width;
  responsive layout, real data and page composition remain the operator's review harness.
