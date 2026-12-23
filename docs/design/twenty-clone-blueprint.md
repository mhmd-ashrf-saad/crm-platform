# Sijilna admin — Twenty clone implementation blueprint

<!-- docs/design/twenty-clone-blueprint.md - bead crm-vve0.1 -->

**Status: BLUEPRINT. Implementation-ready spec for the from-scratch rebuild of the Sijilna admin UI as a literal Twenty CRM clone. No slice is built from this document yet; the 9 slices in §D are the work plan.**

| | |
| --- | --- |
| Date | 2026-12-20 |
| Bead | `crm-vve0.1` (this document); destination of wayfinder map `crm-vve0` |
| Decisions | Recorded on `crm-bi9f`, `crm-ntzs`, `crm-6pt1`, `crm-7xee`, `crm-s76s`, `crm-3hfm`, `crm-vuhw`, and restated in §A |
| Reference | Twenty CRM — `github.com/twentyhq/twenty` (`packages/twenty-ui`, `packages/twenty-front`), storybook.twenty.com, published Figma file; IBM Carbon as secondary reference for token architecture, RTL and non-Twenty surfaces |
| Proof | Prototype branch `proto/twenty-datagrid` at `7e7b7591a` (leads datagrid rebuilt in place), retained for review, **not merged** |
| Prior art superseded | [design-system.md](design-system.md), [design-clone-plan.md](design-clone-plan.md), [reference-research.md](reference-research.md), `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css`, the palette map, `tests/Feature/DesignTokenGuardTest.php` |
| Scope of this change | Docs only. No code, no bundle, no migration, no test edit. |

---

## A. Decisions (locked — do not relitigate)

1. **Licence analysis is out of scope; clone everything; operator reviews licence exposure personally afterwards.**
2. **Rewrite the core views in place (207 views) screen by screen; routes/controllers/AJAX/view names stay; shared cloned components + Twenty tokens live in one Sijilna UI package (`packages/Sijilna/Ui`, started by the prototype).**
3. **Authoring stack: Vue 3 SFC component kit in the Ui package, islands mounted from Blade pages; Twenty's theme tokens (`--t-*`) consumed as source of truth, including the squircle `@supports` block and display-p3 colours.**
4. **STYLING (ruled after the prototype): the Ui package gets its OWN Tailwind build (own config + content globs, palette driven by `--t-*` tokens); utility classes allowed in SFCs; Admin's Tailwind stays only for old screens until they retire.** The `@layer twenty-ui` gotcha the prototype measured — unlayered rules beat layered ones, so Tailwind preflight won over the tokens until Arabic rules were restated unlayered — and how the Ui package's own build avoids it are specified in §B.3.
5. **Arabic RTL from day one: IBM Plex Sans Arabic appended to Inter, 16px/weight-500 floor, no tracking, logical CSS properties only in new components, mirror directional icons only, Western digits in tables/money, terminology per [arabic-terminology.md](../../.agents/context/guides/arabic-terminology.md); checked every screen in `ar` at 360/768/1440 light+dark.**
6. **Table geometry (ruled after the prototype): Arabic minimum tracks ~128–160px for date/money, fewer default columns in Twenty's priority order (rest behind column settings), and on phones (<768) a sticky identity column + checkbox with the rest scrolling. Twenty's 104px min / 12-column layout rejected for Arabic.**
7. **Rollout: big-bang long branch `design/twenty-rebuild`; `main` untouched until one final swap with the full gate; VR baselines recaptured at the end on the branch; slices still verified incrementally inside the branch.**
8. **Measured Twenty numbers (from `crm-7xee` + prototype): row 32, header 32, checkbox col 32 (token `--t-table-checkbox-column-width`) vs 28 (source constant `RECORD_TABLE_COLUMN_CHECKBOX_WIDTH`), cell padding/margin 8, min col 104 (English), toolbar 39, page header 48, nav drawer 180–350 default 220 collapsed 48, side panel 320–600 default 400 vs token `--t-side-panel-width` 500, kanban col 200 (150–400) padding/borders 17, page layout 12 cols / margin 8 / row 55, widget sizes in grid units, modal 300/360/400/53%/1200×800, icons 14/16/20/24 stroke 1.6/2/2.5, durations 75/150/300/1500ms, empty state on spacing tokens.**

### A.1 What is superseded, and where it stops binding

| Superseded | For rebuilt screens | Still binds |
| --- | --- | --- |
| `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css` (`--sijilna-*`) | No. Rebuilt components read `--t-*` only | Old, unrebuilt screens — the file is not deleted until the final swap |
| Palette map in `packages/Webkul/Admin/tailwind.config.js` | No. The Direction A locked palette no longer binds rebuilt screens; Twenty's ramps win | Old screens, until they retire |
| Direction A value table ([design-system.md](design-system.md), [rebrand-palette-directions.md](rebrand-palette-directions.md)) | No. Reference values fill every slot including the ones Direction A "won" | Superseded; kept as history |
| `tests/Feature/DesignTokenGuardTest.php` + `tests/Fixtures/design-token-baseline.json` | Re-pointed at the new token source, or retired at the final swap. **It scans three view roots and committed stylesheets via `tests/Support/design-token-guard.php`; the kit's `resources/assets/css/twenty-clones.css` + `resources/js/**/*.vue` must either be added to its scan roots and baselined, or the guard must be declared exempt for `packages/Sijilna/Ui/**` — one of the two, in slice 2, never "left ambiguous".** Colour literals in the kit are expected and sourced from Twenty; the honest fix is to add the Ui roots to the scanner and write the measured baseline, so growth still fails the build | Old screens until they retire |
| `crm-7qu` token-layer slices (`crm-7qu.12`–`.17` substance) | No | Nothing; they shipped against the old markup |
| `/sijilna/design/tokens` review page | No — replaced in slice 8 by a `/sijilna/design/twenty` page rendering `--t-*` values | Old page until slice 8 |

### A.2 Counts corrected while writing this

The brief and the closed tickets carry stale figures. Measured on `main` at `041c77c57`:

| Figure | In the notes | Measured | Command |
| --- | --- | --- | --- |
| Core Admin views | 207 | **272** blade files (161 under `components/`, 111 outside) | `git ls-files packages/Webkul/Admin/src/Resources/views \| grep -c '\.blade\.php$'` |
| Brand overrides | 16 | **19** blade files | `find packages/Sijilna/Brand -name '*.blade.php' \| wc -l` |
| Shimmer twins | ~45 | **47** files under `components/shimmer/`; 122 views reference shimmer whichever way | `git ls-files \| grep -ic shimmer`, `grep -rl shimmer …/views --include='*.blade.php' \| wc -l` |
| VR matrix | 73 cells | **72 cells / 13 surfaces** (`inventory.json`: `cellCount` 72, `skippedCellCount` 0) | `packages/Webkul/Admin/tests/e2e-pw/visual/inventory.json` |
| Mail render hooks | ~40 in `mail/view.blade.php` | **34** in that file; 1125 `view_render_event` calls across all Admin views | `grep -c view_render_event …/mail/view.blade.php` |
| Inline Vue templates | "inline templates" | **131** blade files call `app.component(` | `grep -rl 'app.component(' …/views --include='*.blade.php' \| wc -l` |
| Inline `app.component(` total | — | 131 views, 150+ registrations (the file count is the coupling figure that matters) | same |
| Arabic font | "IBM Plex Sans Arabic appended to Inter" | **No Plex file is shipped anywhere** — `public/fonts/web` holds Inter DM-serif Poppins only; `--sijilna-font-arabic` names Plex and falls back to `Segoe UI/Tahoma/DejaVu`. Slice 1 must vendor the woff2 (`§D.1`, `§C.6`) or Arabic silently renders in the fallback face | `find . -iname '*plex*' -not -path './vendor/*'` |

README-level note: the "207 views" figure also appears in [design-clone-plan.md](design-clone-plan.md) §3 and [design-system.md](design-system.md); it is historical (a count before the component/view split grew), not a target. The rebuild's own scope counter is the 272-file list.

---

## B. Architecture

### B.1 The Ui package

```text
packages/Sijilna/Ui/
  composer.json            PSR-4 "Sijilna\\Ui\\" -> src/            (added, as in the prototype)
  src/UiServiceProvider.php   views namespace sijilna-ui, blade components, asset URL helper
  resources/
    assets/css/
      twenty-tokens.css     verbatim copy of Twenty's generated theme (2 278 lines), layer UNWRAPPED (§B.3)
      sijilna-arabic.css    the Arabic/RTL layer over --t-* (§C), unlayered
      ui.css                @tailwind base; @tailwind components; @tailwind utilities;
      PROVENANCE.md         source URL + commit + the one mechanical edit (layer unwrap) — auditable
    js/
      ui.js                 island registry + mount contract (§B.6)
      islands/<name>.js     one entry per island: createApp(Component, readConfig(el)).mount(el)
      components/           the SFC kit (§B.5), see taxonomy
    views/components/
      island.blade.php      <x-sijilna-ui::island name="datagrid" :config="[...]" />
  tailwind.config.js        OWN build: prefix "tw-", content = js/**/*.vue + views/**/*.blade.php
  postcss.config.js
  vite.config.js            own entry, outDir ../../../public/sijilna-ui/build
  node_modules/             copied from packages/Webkul/Admin when missing (never committed)
```

Anchors already settled by the prototype and reused unchanged: the package path `packages/Sijilna/Ui`, PSR-4 in `composer.json` + `bootstrap/providers.php` (2 lines, recorded as the same kind of core edit as `BrandingServiceProvider`), the token file name and its 2 278-line content, the SFC decomposition names, the `public/sijilna-ui/build` output directory.

### B.2 Build, linking, coexistence, retirement

**Build.** The Ui package runs its own Vite build, separate from Admin's:

```bash
cd packages/Sijilna/Ui && npm ci && npm run build   # vite build
# outputs: public/sijilna-ui/build/ui.js  and  public/sijilna-ui/build/ui.css  (both committed)
```

- `cssCodeSplit: false` so there is exactly one stylesheet per page (§B.3 depends on total order); `emptyOutDir: true` *with* the [assets-and-bundles.md](../../.agents/context/guides/assets-and-bundles.md) precaution: the committed bundle is tracked, a failed build deletes it, so the build step copies `public/sijilna-ui/build` aside and restores from `HEAD` on non-zero exit. `npm ci`, never `npm install` — commit `packages/Sijilna/Ui/package-lock.json`.
- The entry is one JS module (`ui.js`) that registers a map name → dynamic `import()` of the island component, so a list screen downloads no kanban, board, dashboard or command-menu code; Vite emits `islands/<name>-[hash].js` chunks.
- Rebuilding the Ui bundle and committing it in the same commit as the blade change is the rule the assets guide already enforces for Admin; it applies here verbatim.

**Linking from an Admin page.** One Blade component does all of it, once per page:

```blade
<x-sijilna-ui::island name="record-table" :config="['src' => route('admin.leads.index'), 'locale' => app()->getLocale(), 'dir' => in_array(app()->getLocale(), ['ar','fa']) ? 'rtl' : 'ltr']" />
```

renders

```blade
<div data-sijilna-island="record-table"></div>
<script type="application/json" data-island-config="record-table">{…}</script>
@once @push('styles') <link rel="stylesheet" href="{{ asset('sijilna-ui/build/ui.css') }}"> @endpush
@once @push('scripts') <script type="module" src="{{ asset('sijilna-ui/build/ui.js') }}"></script> @endpush @endonce
```

The `@stack('styles')` / `@stack('scripts')` seams exist in the layout today (`components/layouts/index.blade.php:103,186`), so no core hook is needed and no new route is. `@once` keeps a page with three islands to one stylesheet and one script tag. Cache-busting is the build hash in `asset()`'s manifest argument (slice 2 adds `vite_manifest` for the Ui dir; until then a `?v=<package version>` query is acceptable and recorded).

**Coexistence with the old Admin bundle — and why the kit prefixes its utilities.** For the length of the branch both stylesheets load: `public/admin/build/assets/app-*.css` (old screens) and `public/sijilna-ui/build/ui.css` (rebuilt screens). Two independently compiled Tailwind builds in one document is a name collision waiting to happen: Admin's `tailwind.config.js` re-maps every palette family (`bg-gray-300`, `text-slate-700`) to `--sijilna-*` channels, so an unprefixed kit utility that happened to share a name would repaint the old screens, and vice versa. **Therefore the Ui Tailwind config sets `prefix: "tw-"`**: every utility in a rebuilt SFC is `tw-flex`, `tw-gap-2`, `tw-bg-t-surface`, none of which exists in Admin's build, whose classes stay unprefixed. Kit component classes keep the prototype's `t-` prefix (`.t-datagrid`, `.t-toolbar`, `.t-chip`) and are also absent from Admin's build. The rule that follows: **no unprefixed Tailwind class may appear in a rebuilt blade or SFC**, and a slice's own review checks that the rebuilt view's diff contains no `class="(bg|text|p|m|flex|grid|border|rounded|w|h)-` unprefixed utility.

**Retirement.** Admin's Tailwind build keeps serving old screens until the last slice. At the final swap (§F) the rebuilt views are the whole admin, so (a) no page renders old markup, (b) Admin's `resources/assets/css/app.css` shrinks to whatever old-only surfaces still need — nothing but installer/public-form CSS if those are rebuilt under their own builds, (c) the Admin Vite entry, its tailwind config's palette map, `sijilna-tokens.css` and `DesignTokenGuardTest` are reduced or deleted in one recorded commit, not per slice. Until then no slice edits Admin's tailwind config, app.css, or the token file.

### B.3 The `@layer twenty-ui` gotcha, and the cascade this kit uses

**What the prototype measured.** Twenty's generated theme ships inside a native cascade layer:

```css
@layer twenty-ui { .light { --t-…: … } }   /* and .dark { … } */
```

Two consequences the prototype hit: (i) **unlayered rules beat any layered rule regardless of specificity**, so Tailwind's unlayered preflight (and its utilities) and the Vue SFC `<style scoped>` blocks silently won over everything the tokens declared through the layer — the chip rendered at 11px and the table headers at 13.6px instead of the 16px Arabic floor; (ii) the fix it applied was **restating** the Arabic rules in long unlayered `[lang="ar"] …` selector lists (see the tail of the prototype's `twenty-tokens.css`), which works and is what the branch measured, but duplicates every rule and will drift.

**The Ui package's rule instead: one cascade, no layer of Twenty's and no layer of ours.**

1. `twenty-tokens.css` is copied verbatim **minus its two `@layer twenty-ui { … }` wrappers** — a mechanical unwrap recorded in `resources/assets/css/PROVENANCE.md` with source URL, commit and the diff of the unwrap. The declarations are untouched (light block on `.light` **and** `:root`, dark block on `.dark`, `--t-*` names, `color(display-p3 …)` values, the `@supports (corner-shape: squircle)` block doubling `--t-border-radius-*` to 4/8/16/32/40/80). Nothing of twenty-ui's *component* stylesheet is copied, so the layer had no sibling rules to order against — it only had the power to lose.
2. `resources/js/ui.js` imports in this order: `twenty-tokens.css`, then `sijilna-arabic.css`, then `ui.css` (which is `@tailwind base; @tailwind components; @tailwind utilities;`). Vite concatenates into one `ui.css` in import order, Tailwind 3.4 emits **no** native `@layer` at-rules of its own, so the resulting document is a single unlayered cascade whose precedence is *source order*: tokens → Arabic layer → preflight → component classes → utilities. That is the intended order of everything: a utility in an SFC beats a component class because it is later; the Arabic layer beats the token defaults because it is later and `:lang(ar)` is more specific; nothing is layered, so no rule can win by accident (§B.3's failure mode) and no `@layer` at-rule exists to outrank anything.
3. **Never wrap kit rules in `@layer twenty-ui`, never re-add the wrapper to the token copy, never use `@layer` at all in kit CSS.** Also: no `!important` anywhere in the kit. If a kit rule needs to win, either use a `--t-*` token the way Twenty does, rely on order, or raise specificity by scope (`:lang(ar) …`, `[dir="rtl"] …`).
4. Kit utility styles that must beat a `t-*` component class (rare — e.g. a `tw-h-*` on a `.t-datagrid` child) are written as utilities in the template, which are already later, or the component gets a prop/modifier class (`.t-row--selected`) rather than an inline override.

**The other two conversions the prototype recorded, both kept**: the display-p3 values are carried through untouched (do not convert to hex — the measured `background: color(display-p3 1 1 1)` is the clone), and `--t-zoom` participates in fullscreen modal sizing (`calc(100dvw / var(--t-zoom))`), so modal containers must consume the token, not hard-code dvw.

### B.4 Token architecture

| Layer | File | What it holds |
| --- | --- | --- |
| Twenty generated theme (source of truth) | `resources/assets/css/twenty-tokens.css` | `--t-*` custom properties: ~30 colour ramps × 12 steps in `color(display-p3)`, accent1–12, background surfaces/overlays/radial gradients, border colours, tag pairs (30 × text/bg), snack-bar pairs, spacing 0–32 at 4px steps with `--t-spacing-multiplicator: 4` and `0_5/1_5` half steps, radius xs 2 / sm 4 / md 8 / lg 16 / xl 20 / xxl 40 / pill 999 / rounded 100% plus the squircle `@supports` doubling block, shadows (light/sidebar/bottom-panel/strong/underline/super-heavy), blur 6/12/20 with their saturate/contrast/brightness chains, `--t-font-family: Inter, sans-serif` with sizes 0.625/0.85/0.92/1/1.23/1.54/1.85rem and weights 400/500/600, `--t-text-line-height-lg: 1.5` / `-md: 1.1`, icon sizes 14/16/20/24 and strokes 1.6/2/2.5, durations 0.075/0.15/0.3/1.5, modal size steps 300/360/400/53%/1200×800/fullscreen, `--t-table-horizontal-cell-padding/-margin: 8px`, `--t-table-checkbox-column-width`, `--t-side-panel-width: 500px`, `--t-between-siblings-gap: 2px`, `--t-last-layer-z-index: 2147483647`, code colours + DM Mono, illustration colours |
| Light / dark binding | same file | light block on `.light` **and** `:root` (the prototype added `:root` — keep it, so an island outside a `.light` wrapper still resolves); dark on `.dark`; the server renders `class="dark"` on `<html>` from the `dark_mode` cookie, so no JS toggle is needed by the kit |
| Arabic layer (ours) | `resources/assets/css/sijilna-arabic.css` | `--t-*` restatements under `:lang(ar)` + `[dir="rtl"]` (§C). Imported after the tokens, unlayered |
| White-label bridge (ours) | `resources/assets/css/sijilna-brand.css` (slice 8) | Maps per-client `SIJILNA_BRAND_PRIMARY_COLOR` onto `--t-accent-accent1..12` + `--t-accent-primary`; proposal in §G.4 |
| Assembly | `resources/assets/css/ui.css` | `@tailwind base/components/utilities` for the kit's own build |

Squircle: the `@supports (corner-shape: squircle)` block is consumed as-is; components that carry a Twenty radius use `var(--t-border-radius-md)` etc. and nothing else, so Chromium 139+ draws a 16px superellipse corner where the prototype measured `cornerShape: superellipse(2.2)` on the table card. **A component that hard-codes a radius breaks the squircle.** Geometry constants that Twenty keeps as module constants rather than tokens (row 32, header 32, min col 104→Arabic 128–160, toolbar 39, page header 48, drawer 180–350, kanban 200/17, page grid 12/8/55) are declared once as **kit component tokens** in `sijilna-arabic.css`'s `:root` sibling block — `--sijilna-ui-row-height: 32px`, `--sijilna-ui-header-height: 32px`, `--sijilna-ui-toolbar-height: 39px`, `--sijilna-ui-page-header-height: 48px`, `--sijilna-ui-drawer-width: 220px`, `--sijilna-ui-drawer-collapsed: 48px`, `--sijilna-ui-side-panel-width: 400px`, `--sijilna-ui-kanban-column-width: 200px`, `--sijilna-ui-page-grid-columns: 12`, `--sijilna-ui-page-grid-margin: 8px`, `--sijilna-ui-page-grid-row: 55px`, `--sijilna-ui-col-min: 104px`, `--sijilna-ui-col-min-ar: 128px`, `--sijilna-ui-col-min-money-ar: 160px` — with Twenty's measured value as the default and the Arabic ruling swapping the two column minima under `:lang(ar)`. One place to change, measured against Twenty's source constant named in a comment.

### B.5 Component taxonomy (twenty-ui's decomposition, ported to Vue)

Four tiers, mirroring twenty-ui's own `display` / `input` / `feedback` / `layout` split. Every SFC takes `defineProps` with twenty-ui's prop names where they exist (so a reader who knows Twenty knows the API), `<script setup>`, and no global state — an island owns its state and passes it down.

| Tier | SFCs | Twenty predecessor | Notes |
| --- | --- | --- | --- |
| **Primitives** | `UiButton` (primary / secondary / tertiary / danger, sizes ghost→lg), `UiIconButton`, `UiIcon` (name → inline SVG at 14/16/20/24, stroke 1.6/2/2.5 from `--t-icon-size-*`/`--t-icon-stroke-*`), `UiLabel`, `UiText` (size/color role), `UiTag` (30 tones — `TagChip` from the prototype, extended to the full pair table), `UiCheckbox`, `UiRadio`, `UiToggle`, `UiAvatar`, `UiSpinner`, `UiTooltip` (black 72%, white text, 64% description), `UiFocusRing`, `UiCard`, `UiSnackBar` | `ui/display/{button,text,tag,avatar,icon}`, `ui/input/{checkbox,radio,toggle,button}`, `ui/feedback/{tooltip,spinner,snack-bar}`, `ui/surfaces/card` | No business logic. Every colour is a `var(--t-*)`. Icons are a local 24px-grid set drawn on Twenty's stroke ratios — never an icon font (the old icomoon font dies with the old screens) |
| **Fields** | `UiTextInput`, `UiSearchInput`, `UiSelect`, `UiCombobox`, `UiNumberInput`, `UiTextarea`, `UiDatePicker`, `UiDateRangePicker`, `UiSettingRow`, `UiRadioGroup`, then the record-field dispatch set: `FieldText`, `FieldMoney`, `FieldDate`, `FieldNumber`, `FieldPercent`, `FieldLink`, `FieldEmail`, `FieldPhone`, `FieldRelation`, `FieldChip`, `FieldTag`, `FieldAddress`, `FieldAttachment`, `FieldJson` | `ui/input/*`, `ui/field/*`, `record-field/ui/components/{FieldInput,FieldDisplay,FormFieldInput}` | One props contract: `{ value, mode: 'input' \| 'display', ... }`. `FieldDisplay` renders the cell text `RecordTableCell` already formats. `flatpickr` stays the date engine (already a dep) wrapped behind `UiDatePicker` |
| **Containers** | `UiAppShell` (header 48 + TopBar 39 + drawer), `UiNavigationDrawer` (220 default, 48 collapsed, drag 180–350), `UiTopBar`, `UiPageHeader` (48), `UiPageLayout` (12 cols / 8px margin / 55px row), `UiSidePanel` (400 default, 320–600 drag), `UiModal` (300/360/400/53%/1200×800/fullscreen, `--t-last-layer-z-index`), `UiDropdown`, `UiDrawer`, `UiSection`, `UiScrollWrapper`, `UiTabs`, `UiEmptyState` (gap `--t-spacing-6`, content gap `--t-spacing-2`, description `line-height: var(--t-text-line-height-lg)` and `width: min(100%, max(50%, 48ch))`, actions gap `--t-spacing-2`) | `ui/layout/*`, `ui/navigation/navigation-drawer`, `ui/side-panel`, `ui/modal`, `ui/feedback/empty-state` | These carry the measured constants from §B.4; no screen invents a width |
| **Composites** | `SijilnaRecordTable` (prototype name kept) + `RecordTableRow`, `RecordTableHeaderCell`, `RecordTableCell`, `RecordTableCheckboxCell`, `RecordTableEmptyState`, `RecordTableToolbar`, `RecordTablePagination`, `RecordTableFilterPanel`, `RecordTableColumnSettings`, `RecordTableExportMenu`, `RecordTableMassActions`, `RecordBoard` (kanban column 200 / card / drag 17px padding-and-border), `RecordShowPage` + `RecordTimeline`, `CommandMenu` (⌘K palette + global search), `UiWidget` + `UiWidgetGrid` (grid units, 12 desktop / 1 mobile), `UiFormLayout`, `UiIntegrationCard` | `record-table/*`, `record-board/*`, `command-menu/*`, `dashboards/*`, `record-show/*` | An island is a composite plus its data fetch; nothing below this tier knows an HTTP endpoint |

### B.6 How a Blade page hands data to a Vue island

**Data (record lists, fields, filter options): kept as the prototype proved it — the island fetches the existing JSON endpoint.** `data-src="…"` names a route the controller already serves for its own AJAX (`admin.leads.index?view_type=table`, `admin.contacts.persons.index`, …), the island appends `pagination[page]`, `pagination[per_page]`, `sort[column]`, `sort[order]`, `filters[...]` and reads `{columns, records, meta}` back. No new endpoint, no controller change, no duplicated query, no Blade-dumped rows. Sorting, debounced search, pagination and per-page hit that endpoint today (the prototype walked all four against the real admin).

**Config (labels, locale, direction, view type, permissions): NOT in `data-*` attributes.** One JSON script block per island:

```blade
<script type="application/json" data-island-config="record-table">{ "labels": { … }, "permissions": ["leads.export"], … }</script>
```

and the entry reads `document.querySelector('[data-island-config="' + el.dataset.sijilnaIsland + '"]')`, `JSON.parse`s it and passes it as the root props. Justification, both measured on the prototype: (i) the prototype crammed a ~20-key label map into `data-labels` — as a *hand-built* `json_encode` argument list with `JSON_UNESCAPED_UNICODE`, which is an escaping minefield the moment an Arabic label contains `"` or `'`, and it made every publish point a PHP expression; (ii) it forces the mount entry to be island-specific, so `ui.js` cannot be the generic registry the code-split design needs; (iii) `json_encode` of a single `:config` array is one line in the Blade component and the entry stays generic. Labels themselves come from `trans('admin::app.…')` in the Blade component — never hard-coded in an SFC (the prototype's per-island `ar`/`en` string literals are deleted as each island lands).

**Mount timing — a contract, not a race.** Today the layout's `app.js` creates `window.app = createApp(...)` and the layout's inline script mounts it on `window.load`; blade `app.component(...)` calls register before that. The prototype mounted its island on `load` + `requestAnimationFrame` to sit *after* the root mount, which works only because the root app replaces DOM under `#app` once. Behaviour, replacing that with a contract:

1. `ui.js` defines `window.SijilnaUi.mountAll()` — idempotent (each element gets `el.__siIsland = true`), scanning `[data-sijilna-island]` not yet mounted, and per name dynamically `import()`ing the island and mounting it with the config props.
2. `ui.js` runs `mountAll()` on `DOMContentLoaded` when the document is still loading, else immediately.
3. The Admin layout's inline mount script dispatches `document.dispatchEvent(new CustomEvent('sijilna:layout-mounted'))` immediately after `app.mount("#app")`; `ui.js` listens and re-runs `mountAll()`. That covers both worlds: today's islands mount before the root app (no interference — the root app must treat the island host as a static element, which it does since no bindings sit on it), and a rebuilt shell that mounts its own interactive chrome after its own app has mounted its islands deterministically.
4. From slice 1 on, the rebuilt shell layout **does not wrap the page content in the old runtime-compiled root app** — the page slot is plain Blade, and the old Vue app only owns the header/sidebar pieces that are not rebuilt yet. That removes the "mounted Vue app inside a mounted Vue app" hazard entirely on rebuilt shells.

**Island vs. Blade — the rule that keeps the clone honest.** Blade keeps: the page (layout, page header, `view_render_event` hooks), server-rendered lists that never change without a reload, and anything ACL-gated at render time. Vue islands take: anything that fetches, sorts, filters, drags, opens a panel/modal, or holds selection — i.e. exactly the surfaces twenty-front owns client-side. A Blade partial that would need to re-render on state change is a symptom of a missing island.

### B.7 Retiring the inline Vue templates

131 blade files call `app.component(`; some are the screen itself (`v-leads`, `v-mail`, `v-activities`, `v-quote`, `v-persons`), most are components (`v-dropdown`, `v-drawer`, `v-modal`, `v-date-picker`, `v-avatar`, `v-charts-*`, `v-datagrid*`, `v-accordion`, `v-tabs`, `v-flash-group`, `v-activity*`, `v-quote*`, `v-lookup-component`, `v-price-component`, `v-email-component`, `v-phone-component`, `v-address-component`). The rule is per slice, not global:

1. A slice that owns a screen deletes that screen's `app.component(...)` block and its `@push('scripts')` inline registration with the screen's markup rewrite, replacing it with `<x-sijilna-ui::island>` (or with a server-rendered Blade partial when the piece is static).
2. A slice that needs a shared component (dropdown, modal, drawer, tabs, date picker, avatar) adds the SFC to the kit and **only** the screen it is rewriting uses it in that slice. The old inline `v-dropdown` keeps serving old screens untouched; two implementations of a dropdown existing at once is accepted and named, and both die when the last screen that used the old one is rebuilt. No slice sets out to rewrite a shared component "for everyone at once" — the datagrid is the sole exception (§D.2), because 28 views include it and the composite is the slice's whole subject.
3. The kit's SFC replaces the old component's *props contract*, not one-to-one the old props: the old `v-datagrid` had 60+ props built around the server's Blade-rendered `table` partial; the new `SijilnaRecordTable` takes `src` + column metadata from the JSON response (§B.6). Rewrites that try to preserve the old prop list are rejected on sight.
4. The old Admin bundle (app.js, app.css, the icomoon icon font, Tailwind preflight) is not unloaded per slice. Its retirement is one commit at the final swap (§F).

---

## C. Arabic + RTL rule set for the kit

C.0 states the measured starting point; C.1–C.7 are the rules a component author follows. Everything here is CSS the kit ships, not a per-screen checklist.

### C.0 Measured starting point

- Twenty's theme has **no** Arabic, no bidi tokens, and `--t-font-family: Inter, sans-serif` — the Arabic layer is ours, on top of `--t-*` (§A.5, `crm-6pt1`).
- Twenty's own RTL support could not be verified from source (the earlier release-note claim of RTL mirroring stays unverified), so nothing is expected to come for free.
- **No IBM Plex Sans Arabic file ships in this repo** (§A.2). Today the family name in `--sijilna-font-arabic` resolves to no `@font-face` and text falls back to `Segoe UI`/`Tahoma`. `public/fonts/web/inter/inter-100-900-latin{,-ext}.woff2` exists for Latin. Slice 1 vendors Plex Arabic (`§C.6`).
- The prototype's Arabic CSS is the *measurement instrument* for the rules below: it proved `16px / 500 / 1.5` on cells, chips, headers, toolbar, pagination and empty state is what makes the Arabic grid readable, and it proved the unlayered restatement problem (§B.3).

### C.1 Logical properties only

New components write **only** logical properties. Physical `left`/`right`/`top`/`bottom` are allowed only where no logical form exists, and then with a `[dir="rtl"]` twin declared in the same file.

```css
/* allowed */  margin-inline: var(--t-spacing-2);      padding-inline-end: var(--t-spacing-1);
               inset-inline-start: 0;                   border-inline-start: 1px solid var(--t-border-color-light);
               border-end-start-radius: var(--t-border-radius-sm);   text-align: start;
               translate: -4px 0; /* only if mirrored */
/* rejected */ margin-left / padding-right / left / right / border-left / border-radius: 4px 0 0 4px / text-align: left
```

- **Box-shadow has no logical form.** Twenty's sidebar shadow is `-4px 4px 4px 0 rgb(… / .005)` — a *physical* negative x. It is mirrored explicitly: `[dir="rtl"] .t-drawer-edge { --tw-shadow-x: 4px; }` via a `--t-ui-shadow-x` custom property on the element, not a second rule duplicating the box-shadow (that is the physical declaration the retired token layer's mirror block used to patch; the views now carry logical direction utilities and a lint forbids physical ones — do not repeat the shape).
- **`background-position` has no logical form** either — the one place in the old pass that kept a physical property with an RTL override (`.custom-select`) and the kit does the same (`[dir="rtl"] { background-position-x: calc(100% - 10px) }`), with the physical-coordinate exception commented as such.
- A component that ships a physical property without a twin fails review. The review check is mechanical: `grep -nE '(^|;)\s*(margin|padding|border|inset)-(left|right)|text-align:\s*(left|right)|(^|[;{ ])(left|right):' <file>`.

### C.2 Type floor, by component size

In `:lang(ar)` the kit restates the sizes Twenty uses below the floor. This block lives in `sijilna-arabic.css`, imported after the tokens (§B.3), so it wins by order and specificity:

```css
:lang(ar) {
  --t-font-size-xxs: 1rem;   /* was 0.625rem */
  --t-font-size-xs: 1rem;    /* was 0.85rem  → 16px */
  --t-font-size-sm: 1rem;    /* was 0.92rem  → 16px */
  --t-font-size-md: 1.125rem;/* was 1rem     → 18px (the old body role) */
  --t-font-weight-regular: 500;
  --t-text-line-height-md: 1.5;      /* 1.1 is Latin-label-only; Arabic opens to 1.5 */
  letter-spacing: normal;
}
:lang(ar) *,
[dir="rtl"] * { letter-spacing: normal !important; }   /* no tracking on Arabic anywhere */
```

plus, for the few roles Twenty sets as literal px in component code, the kit classes carry the Arabic value themselves:

| Role | Latin (Twenty) | Arabic rule |
| --- | --- | --- |
| Table cell text, chip, header label, toolbar text, pagination, empty-state copy | `--t-font-size-xs` / 13.6px | 16px, weight 500, line-height 1.5, `letter-spacing: normal` (the prototype's measured set) |
| Table header label | 13.6px / 500 | 16px / 600 |
| Page-header title (`t-page-header .t-title`) | 1.23rem / 600 | 1.23rem (19.7px) / 600, line-height 1.4 |
| Body prose (empty states, descriptions, settings help text) | `--t-font-size-sm` | 16px / 500 / 1.5 |
| Chip / tag | 11px / 500 | 16px / 500 (measured: the prototype's chip is 16/500 in `ar`) |
| Caption / helper / secondary label | 0.85rem | 16px / 500 — **the floor has no exceptions**; if a caption does not fit, the layout is wrong |
| Code / ids in the UI | `--t-code-font-family` DM Mono | DM Mono unchanged (Latin/digits), 14px |

`font-family` is never switched per component: the stack is `var(--t-font-family)` everywhere, with the Arabic face *appended* to Inter in the token so a mixed string picks the right face per glyph:

```css
:root, .light, .dark { --t-font-family: Inter, "IBM Plex Sans Arabic", "Noto Sans Arabic", "Segoe UI", Tahoma, sans-serif; }
```
This is the one edit to the copied token file besides the layer unwrap, and it lives in `sijilna-arabic.css` as a `--t-font-family` restatement rather than in the copy — keeping `twenty-tokens.css` a pure verbatim file with a documented provenance (§B.3).

### C.3 Numbers, dates, money, mixed strings

- **Western digits in tables and money, always** (the current rule; `crm-6pt1`). Dates render `2026-12-20` / locale `d M Y` with Western digits — the `FieldDate` display formatter passes through the server-rendered string, and the datagrid formatter never calls `Intl.NumberFormat` with an `ar-EG` locale (that would produce Arabic-Indic digits).
- **Money is a `bdi`-wrapped, nowrap unit**: `formatMoneyCell()` in `Admin/src/DataGrids/Concerns/FormatsMoneyCells.php` already wraps the currency token in `<bdi dir="ltr"><span class="whitespace-nowrap">` so the grid cannot split `2 000.00 US$` mid-symbol and the bidi algorithm cannot reorder it. `RecordTableCell`'s money branch keeps that shape — it strips tags for text cells but must **keep** the `bdi`/`nowrap` structure for the money type (a `FieldMoney`/`RecordTableCell` test asserts the `bdi` survives).
- **Mixed Arabic/Latin** (`FR-2026-001` inside a sentence, an email address inside a link cell, `Leo` from an English attribute inside an Arabic label): the cell/label is `unicode-bidi: plaintext` + `text-align: start` on the *cell text wrapper*, so the first strong character decides the run; the value itself is never wrapped in `dir="ltr"` unless it is an identifier/URL — directory links, emails, phones and codes get `dir="ltr"` inline. This is a component rule (`RecordTableCell` types `link`/`email`/`phone`/`number`/`id` set `dir="ltr"` on the value, `text`/`relation`/`chip`/`tag` do not).
- Terminology: every label that moves into the kit's Blade component config comes from `trans()` keys whose Arabic values follow [arabic-terminology.md](../../.agents/context/guides/arabic-terminology.md). A new key the kit needs is added to the Admin package's `Resources/lang/ar/app.php` (the package owns the translations, not the kit — the kit is view-less-or-owned, but the strings stay in the Admin lang files, matching the views-follow-translations rule); an existing Arabic word that is not in the glossary is a bug the reviewer files, not an implementer's invention.

### C.4 Table geometry in Arabic (supersedes Twenty's 104px / 12-column literal)

`--sijilna-ui-col-min: 104px` is the Latin default and stays for `:lang(en)`. Under `:lang(ar)`:

```css
:lang(ar) {
  --sijilna-ui-col-min: 128px;         /* generic text/relation/chip columns */
  --sijilna-ui-col-min-date: 124px;    /* 16px Arabic date "20 ديسمبر 2026" needs a full read */
  --sijilna-ui-col-min-money: 160px;   /* nowrap money + currency token */
  --sijilna-ui-col-min-name: 160px;    /* the identity column */
}
```

The grid template is `var(--t-table-checkbox-column-width) repeat(N, minmax(var(--sijilna-ui-col-min-<per-column-kind>), 1fr)) 32px` — per-column kind comes from the column metadata, falling back to the generic minimum. **Fewer default columns**: Twenty's priority order (its record table shows a seeded default set and hides the rest behind column settings) is the default set; the leaders are the identity column, the stage/status chip and the money/date of record; every other column starts hidden and appears through `RecordTableColumnSettings`, persisted per user (the existing saved-filters/column-settings store, `admin.core_config`-backed per-user config or the existing datagrid column preference — slice 2 reuses the existing persistence rather than inventing one). A 12-column Arabic table at 1440px was measured at 1312px of inner width for 326px of viewport at 360 — the combination of wider tracks and fewer defaults is what removes that scroll at 1440; it cannot remove it at 360, which is what C.5 is for.

**Phone pattern (<768px), required, not optional.** One sticky identity column plus the checkbox:

```css
@media (max-width: 767px) {
  .t-datagrid { --sijilna-ui-sticky-identity: 1; }
  .t-table-scroll { overflow-x: auto; overscroll-behavior-x: contain; }
  .t-header-row, .t-row { position: relative; }
  .t-checkbox-cell, .t-checkbox-head { position: sticky; inset-inline-start: 0; z-index: 3;
    background: var(--t-background-primary); border-inline-end: 1px solid var(--t-border-color-light); }
  .t-cell--identity, .t-header-cell--identity { position: sticky;
    inset-inline-start: var(--t-table-checkbox-column-width); z-index: 3;
    background: var(--t-background-primary); min-width: 160px; max-width: 200px;
    border-inline-end: 1px solid var(--t-border-color-light); }
  .t-row--selected .t-cell--identity, .t-row--selected .t-checkbox-cell { background: var(--t-background-secondary); }
}
```

The identity column is the record's name/primary column (its index is the grid's `primary_column`). It stays 32px tall like every row; only the horizontal axis scrolls. A screen whose grid has no identity column (an attachment list) declares itself exempt in the island config and gets a card list instead.

**Row/header heights stay Twenty's** (32/32) — the 16px Arabic text measures 24px of line box with `line-height: 1.5`, which fits 32 with 4px of vertical padding; the prototype measured exactly that, so density is not re-opened (§G.3 is where a taller density mode would be proposed).

### C.5 Icons and direction

- Mirror directional icons only: arrow, chevron, reply, reply-all, forward, back/next, and the sorting chevron when it means "ascending". A single `UiIcon` prop `directional` drives `transform: scaleX(-1)` under `[dir="rtl"]`; never mirror a logo, a neutral glyph, a chart, a clock, a person, or an attachment.
- Icons never carry text; an icon-only button needs `aria-label` from a `trans()` key (the kit ships no English-only labels).
- Numbers that read as direction (a chevron next to "next page", a breadcrumb separator) mirror; the sort arrow's *direction* is state (asc/desc) and is drawn pointing up/down, never left/right — so it does not mirror.

### C.6 Fonts — what slice 1 must ship

`public/fonts/web/inter/*.woff2` exists; **IBM Plex Sans Arabic does not** (§A.2 `/ C.0`). Slice 1 adds `public/sijilna-ui/fonts/plex-arabic/{plex-arabic-arabic-400,500,600,700}.woff2` (or the subset the build picks) and declares:

```css
@font-face{font-family:"IBM Plex Sans Arabic";font-style:normal;font-weight:400;font-display:swap;
  src:url("/sijilna-ui/fonts/plex-arabic/plex-arabic-arabic-400.woff2") format("woff2");
  unicode-range:U+0600-06FF,U+0750-077F,U+08A0-08FF,U+FB50-FDFF,U+FE70-FEFF,U+200C-200E,U+2010-2011,U+204F,U+2E41,U+FB50-FDFF;}
/* 500/600/700 likewise, latin face comes from Inter */
```

- `unicode-range` scoped to Arabic blocks so an Arabic page does not download the Arabic face for Latin-only text and vice versa — and so Latin glyphs keep using Inter, which is what "IBM Plex Sans Arabic appended to Inter" means.
- Because weight 500 is the Arabic floor, the **500 face must be preloaded** (`<link rel="preload" as="font" type="font/woff2" crossorigin>` in the shell head, pushed by the Ui island component's `@once` block).
- The font files are committed (no runtime download, no CDN). Licence: IBM Plex Sans Arabic is OFL 1.1; the OFL notice goes in `THIRD-PARTY-NOTICES.md` in the same commit (the wordmarks are outlines and carried no notice — a live webfont does).

### C.7 The per-screen Arabic gate

Every slice's screens are checked in `ar` at **360 / 768 / 1440 in light and dark** before the slice is reported done: no horizontal document overflow (`documentElement.scrollWidth === innerWidth`), the page header does not wrap (the prototype measured 129.6px at 360 — the new header uses the mobile sticky pattern from C.4 and its own wrap-safe layout, and the check asserts `offsetHeight <= 56` at 360), every Arabic cell at 16/500/1.5, chips at 16/500, and a full-page screenshot pair kept with the slice's report. `en` is captured alongside at 1440 for regression against the Twenty clone itself (Latin sizes must stay Twenty's 13.6px — the Arabic layer must not leak into `en`).

---

## D. Screen-by-screen inventory and ordered build plan

### D.1 Inventory (from `crm-vuhw`, counts re-measured per §A.2)

| # | Surface | Route(s) | Core view files (lines) | Archetype | Size | Twenty coverage | Risk |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | Auth: login / forgot / reset | `admin.session.*` | `sessions/{login,forgot-password,reset-password}.blade.php` (84–129), Brand overrides for all three | centred card form | S | partial (Twenty's login is a split screen; the clone's card is the field kit) | Brand override precedence; the tagline's only approved placement |
| 1b | Errors, help | `admin.errors.index`, `admin.help.index` | `errors/index.blade.php` (65), `help/index.blade.php` (182), Brand overrides | empty state | S | via `EmptyState` | — |
| 2 | Shell: layout, sidebar, header, notifications, quick-create, tabs | every admin page | `components/layouts/index.blade.php` (205), `sidebar/desktop/index.blade.php` (133), `sidebar/mobile/**`, `header/index.blade.php` (204), `header/{notifications,quick-creation}`, `tabs.blade.php`, 4 Brand overrides | app shell | L | **covered** (`AppShell` 48 + `TopBar` 39 + `NavigationDrawer` 220/48 + command menu) | `#app` root Vue app currently owns the whole page; 1125 `view_render_event` hooks pepper the shell; ACL gate on every nav item; RTL + dark; **old inline components (v-dark, v-dropdown, v-notifications) live here** |
| 1b | Command search (mega-search) | `admin.search.*` AJAX | `header/desktop/mega-search.blade.php` (897), `header/mobile/mega-search` (594), 6 shimmers | command palette | L | **covered** (`CommandMenu`) | 2 large inline Vue islands; no CRUD, so safe |
| 3 | Shared datagrid | 28 views include it | `components/datagrid/index.blade.php` (636), `table.blade.php` (486), `toolbar.blade.php` (5) + `toolbar/{search,filter,pagination,mass-action,column-settings}.blade.php` (913 in the filter alone), `export/index.blade.php` (131) | record table | L | **covered well** (`record-table/*`, geometry all measured) | **Highest blast radius**: every list screen renders through it; 9 inline Vue components; export is ACL-gated (`crm-hb1`); filters/saved filters/mass actions/export are real AJAX |
| 3b | Leads table | `admin.leads.index?view_type=table` | `leads/index.blade.php` (70), `leads/index/table.blade.php` (24), `leads/index/view-switcher` | record table | S (once 3 exists) | **covered** | prototype proved the route/AJAX seam |
| 4 | Leads kanban (default view) | `admin.leads.index` | `leads/index/kanban.blade.php` (882), `leads/index/kanban/**` toolbar/filter/search/card-settings, shimmers | board | L | **covered** (`record-board`, 200/150–400, 17) | draggable.js + AJAX stage updates; the kanban is the default view, so the shell must not ship a table-first assumption |
| 4b | Lead create/edit | `admin.leads.create`, `.store`, `.edit`, `.update` | `leads/create.blade.php` (253), `leads/edit.blade.php` (229), 17 `components/attributes/edit/**` editors | form | L | partial (form fields via `FormFieldInput`, Attio/Carbon secondary) | 17 attribute editors are inline Vue (`v-lookup-component`, `v-price-component`, `v-email-component`, `v-phone-component`, `v-address-component`, `v-inline-*-edit`); AI endpoint |
| 4c | Lead record view | `admin.leads.view` | `leads/view.blade.php` (145), `view/person` (387), `view/stages` (258), `view/quotes` (274), `view/products`, `view/attributes` (50) | record detail | L | **covered** (`RecordShowPage` + `UiSidePanel`/`RecordTimeline`) | tabbed Vue stage component; side panel vs full page vs split view is a fog item (§G.1) |
| 4d | Lead activities panel | — | `components/activities/**` (incl. `v-activity*`, `v-file-activity`, `v-note-activity`, `v-mail-activity`, `v-activity-participants`) | timeline | M | covered (`RecordTimeline`) | shared with the activities slice |
| 5 | Contacts (persons / organizations) | `admin.contacts.persons.*`, `admin.contacts.organizations.*` | `contacts/persons/index.blade.php` (360) + create/edit + view + attributes + organization; `contacts/organizations/index.blade.php` (51) + forms | record table + record detail | M/L | **covered** | inline `v-persons`; Google export polling; organizations is the simplest screen in the admin — build it first inside the slice |
| 6 | Dashboard | `admin.dashboard.index`, `admin.dashboard.stats` | `dashboard/index.blade.php` (206) + 8 widgets + 8 shimmers; `dashboard/pdf.blade.php` (469) | dashboard grid | L | **covered well** (`PageLayout` 12 cols/8/55, widget min sizes, chart widgets) | chart.js + mPDF; the widget grid is the only 12-column layout that *survives* the Arabic ruling (§C.4 rejects only the *table*'s 12 columns) |
| 7 | Quotes | `admin.quotes.*` | `quotes/index.blade.php` (89), `quotes/create.blade.php` (1001), `quotes/edit.blade.php` (1030) + `v-quote`/`v-quote-item-list`/`v-quote-item` | form + table | L | partial (form kit; Twenty has no quote document) | 1000-line inline Vue quote builders with item rows, totals, money math |
| 7b | Quote PDF / print | `admin.quotes.print` | `quotes/pdf.blade.php` (679, mPDF) | print chrome | M | **none** | absolute mm widths summing inside 577pt (§E.2) — a print medium, not a screen |
| 8 | Activities + calendar | `admin.activities.*` | `activities/index.blade.php` (1345), `activities/edit.blade.php` (464) + `v-activities`, `v-calendar`, `vue-cal` | calendar + list | L | partial (calendar not a Twenty surface; timeline yes) | 1345 lines; vue-cal is the engine, styling is ours; inline templates |
| 8b | Mail | `admin.mail.*` | `mail/index.blade.php` (745), `mail/view.blade.php` (2012) | list + reader | XL | partial (reader = record detail + side panel) | **Single largest screen**; 9 inline Vue islands; **34 `view_render_event` hooks in one file**; IMAP actions; the highest-risk rewrite in the admin |
| 9 | Settings hub + CRUD | `admin.settings.*`, `admin.configuration.*` | `settings/index.blade.php` + 43 files under `settings/**` (attributes, pipelines, sources, types, tags, roles, users, webhooks, workflows, data-transfer, web-forms) | settings pages + forms | L (formulaic, wide) | partial (settings CRUD; Attio as secondary) | ACL matrix; 43 files but mostly the same form; the workflow builder and web-form builder are the two complex forms |
| 9b | Products, warehouses | `admin.products.*`, `admin.settings.warehouses.*` | `products/**` (6) + settings/warehouses | record table + form | M | covered (table) | — |
| 9c | Web forms (settings + public) | `admin.settings.web_forms.*`, public routes | `settings/web-forms/**` + `packages/Webkul/WebForm/**` (13 views) | public form | M | **none** | own layout (`web_form/components/layouts`), Brand overrides, own build pipeline |
| 9d | Installer wizard | `installer.*` | `packages/Webkul/Installer` (7 views) | wizard | M | **none** | runs before the app is installed — has its own layout and asset build; **out of the admin's shell**, separate build unit |
| 9e | Marketing pages | public routes | `packages/Webkul/Marketing` + Brand overrides (`marketing/{layout,index,offer,contact}`) | static pages | M | **none** | landing design, not a clone of anything |
| 9f | Email templates | — | `emails/layout.blade.php` (Brand override) + 4 mail views | mail chrome | S | **none** | Blade-based mail, no Vue; the tagline's only other approved placement |
| — | Design token review page | `/sijilna/design/tokens` | `Brand:design/tokens.blade.php` (890) | reference page | S (replace) | n/a | superseded; replaced in slice 9 or 8 |

Cross-cutting weights carried by every slice: **47 shimmer files** under `components/shimmer/` (each rebuilt screen's loading state is rebuilt with it, against the new card/table geometry — a shimmer whose blocks do not match the rebuilt rows is a visible regression); **1125 `view_render_event` hooks across the admin** (34 in `mail/view.blade.php` alone) that must either survive a rewrite or be knowingly dropped in a listed exception row (§F.4); the **Brand override precedence** (`packages/Sijilna/Brand/resources/views/**` replaces core files wholesale, so a slice that rewrites a core file must rewrite or delete the Brand twin in the same commit — 19 override files); and the admin path prefix `config('app.admin_path')` (default `admin`, `APP_ADMIN_PATH` overridable), so no route or URL is hard-coded in a kit component.

### D.2 The shared datagrid is one slice, and it moves everything

Every list screen (`28` views include `x-admin::datagrid`) renders through the same two files. That makes slice 2 the only cross-cutting slice, and the rule for it: **slice 2 rebuilds `components/datagrid/**` and the leads table; the other 27 include-sites are then re-styled by their own slice's markup edits without touching the composite again.** A slice that cannot yet move its screen keeps the old include — the old datagrid files are not deleted in slice 2, they are deleted when the last include-site is rebuilt (slice 9's final tally). Two datagrid implementations coexist for the length of the branch; the naming keeps them apart (`components/datagrid/**` old, `SijilnaRecordTable` new).

### D.3 Per-slice gate (identical for all nine)

| Check | Requirement |
| --- | --- |
| Build | Ui Vite build green (`cd packages/Sijilna/Ui && npm run build`, exit 0, report summary line) **and** plain `php artisan view:clear`; when a slice edits an Admin blade only, no Admin Vite rebuild is needed unless a class changed (if it did: `npm run build` in `packages/Webkul/Admin` and commit `public/admin/build/**` with the blade, per [assets-and-bundles.md](../../.agents/context/guides/assets-and-bundles.md)) |
| Suite | `make test` green on the branch (847 passed on `main` at the branch point); no test weakened or skipped to get there |
| E2E | Playwright `packages/Webkul/Admin/tests/e2e-pw` for the screens the slice touched |
| Visual | The slice's own screens captured in `ar` at 360/768/1440 light+dark **plus** `en` at 1440; no horizontal document overflow; kept with the slice's report. (Branch-level VR recapture happens once at the end, §F.3) |
| Live | Live check on `http://127.0.0.1:8002` — real login, real navigation, HTTP 200 codes asserted, not assumed |
| Arabic | §C.7 |
| Links | The built page loads exactly one `sijilna-ui/build/ui.css` and one `ui.js`; no `.hot` file in `public/` |

### D.4 Slice 1 — Shell + auth (+ the kit's foundation)

| Field | Value |
| --- | --- |
| Screens / routes | Login, forgot-password, reset-password (`admin.session.*`), errors, help; **the shell** for every admin page (header, sidebar/drawer, page header, tabs, notifications, quick-create); theme toggle |
| Core view files | `components/layouts/index.blade.php` (205), `layouts/anonymous.blade.php`, `layouts/sidebar/desktop/index.blade.php` (133), `layouts/sidebar/mobile/**`, `layouts/header/index.blade.php` (204), `header/{notifications,quick-creation}.blade.php`, `layouts/tabs.blade.php`, `sessions/{login,forgot-password,reset-password}.blade.php`, `errors/index.blade.php`, `help/index.blade.php`; Brand twins: `admin/components/layouts/**` (4), `admin/sessions/*` (3), `admin/errors/index.blade.php`, `admin/help/index.blade.php` |
| Kit components added | Foundation: `tailwind.config.js` (prefix `tw-`), own Vite build, `ui.js` registry + mount contract, `<x-sijilna-ui::island>`, the `--sijilna-ui-*` layout tokens, `sijilna-arabic.css`, **the Plex Arabic woff2 + `@font-face` + preload** (`§C.6`), `UiIcon` (+ the icon set drawn on Twenty's 24-grid), `UiButton`, `UiIconButton`, `UiText`, `UiCard`, `UiFocusRing`. Shell: `UiAppShell` (header 48 + TopBar 39), `UiNavigationDrawer` (220 default / 48 collapsed / 180–350 drag), `UiTopBar`, `UiPageHeader` (48), `UiDropdown` (the header menus), `UiFlashGroup`, `UiTooltip`, `UiSnackBar` |
| Twenty source cloned | `ui/layout/navigation/navigation-drawer` (constants 180/350/220/48), `ui/layout/top-bar/components/TopBar.tsx` (39px), `ui/layout/constants/AppHeaderHeight.ts` (48), the login split-screen of twenty-front's sign-in, `ui/feedback/tooltip`, `ui/display/button` |
| Effort | **L** — 3–4 days of one worker. The kit's build plumbing, the mount contract and the font are the half of it nobody sees |
| Risks | (a) the old root Vue app wraps the whole page inside `#app`; slice 1 must move the page slot out of the runtime-compiled root app's reactive ownership (§B.6.4) or islands will be wiped on re-render; (b) 1125 `view_render_event` hooks run through the shell — every hook inside a rebuilt shell file must be re-emitted at the equivalent position; (c) Brand override precedence: the 9 shell/auth override files must be rewritten in the same commit or branding silently stops applying ([rebrand-boundary.md](../../.agents/context/guides/rebrand-boundary.md)); (d) ACL-driven nav (bouncer permissions) must be preserved item-for-item — a missing gate is an authorization bug, not a design one; (e) `mega-search` stays old-markup in this slice — its 897+594-line islands and 6 shimmers are **slice 1b**, the next slice |
| Per-slice gate | D.3, plus: login for real through the new form (session cookie set, redirect to dashboard), 401 on wrong password, nav item count identical to `main`'s for an all-permission role and for a restricted role, dark toggle survives reload via the cookie, and route prefix `APP_ADMIN_PATH` respected |
| Stubbed | Notifications panel content keeps its old AJAX call behind the new dropdown shell; quick-create opens the old modal; the mega-search trigger is a non-functional button in this slice (its island is slice 1b) |

### D.5 Slice 1b — Command search (mega-search → `CommandMenu`)

| Field | Value |
| --- | --- |
| Screens / routes | Global search from header / mobile (`admin.search.*` AJAX endpoints), plus the keyboard palette |
| Core view files | `header/desktop/mega-search.blade.php` (897), `header/mobile/mega-search` (594), 6 shimmer files under `components/shimmer/header/**` |
| Kit components added | `CommandMenu` (palette, grouped results, recent items), `UiSearchInput`, `UiKbd`, `UiSpinner` |
| Twenty source cloned | `command-menu` module — palette sizing inferred from Twenty's modal/type tokens (23px item height is not measured in Twenty; **state the value the slice chose in its report**, don't invent a tooltip claim), result groups, `⌘K` affordance |
| Effort | **M** — 1–2 days |
| Risks | Two large inline Vue islands; the result types (leads, persons, organizations?) come from the AJAX payload shape — the island must consume today's shape rather than a wished-for one; keyboard handling under RTL (`ArrowLeft/Right` must not be assumed to mean prev/next) |
| Per-slice gate | D.3 + keyboard-only open/navigate/close, focus trap, `Escape` returns focus to the trigger, results for a real search term identical to `main`'s payload |
| Stubbed | Result-type icons beyond the existing types; no recent-items persistence in this slice |

### D.6 Slice 2 — Shared datagrid + leads table

| Field | Value |
| --- | --- |
| Screens / routes | `admin.leads.index?view_type=table`; the composite becomes the target for the other 27 include-sites |
| Core view files | `components/datagrid/index.blade.php` (636), `components/datagrid/table.blade.php` (486), `components/datagrid/toolbar.blade.php` + `toolbar/{search,filter,pagination,mass-action,column-settings}.blade.php`, `components/datagrid/export/index.blade.php` (131), `components/datagrid/column-settings.blade.php`, `components/datagrid/export/**`, `leads/index.blade.php`, `leads/index/table.blade.php`, `components/shimmer/datagrid/**` |
| Kit components added | `SijilnaRecordTable` + `RecordTableRow`, `RecordTableHeaderCell`, `RecordTableCell`, `RecordTableCheckboxCell`, `RecordTableEmptyState`, `RecordTableToolbar`, `RecordTablePagination`, `RecordTableFilterPanel`, `RecordTableColumnSettings`, `RecordTableExportMenu`, `RecordTableMassActions`, `UiTag` (30 tones), `UiCheckbox`, `UiEmptyState`, `UiModal` (export dialog), plus the Arabic geometry tokens and the sticky mobile pattern (§C.4) |
| Twenty source cloned | `record-table/*` — row 32, header 32, checkbox token 32, cell padding/margin 8, min col 104 (→ Arabic 128/160 per §C.4), sticky header row, selection bar, per-column actions menu, empty state on spacing tokens, column-settings popover, filter chips |
| Effort | **L/X** — 4–5 days. This is the slice the prototype half-built; its report is the map of what remains |
| Risks | (a) **Export ACL** — the prototype stubbed the export control and broke two assertions (`ExportControlPermissionTest:75,83` expect `<v-datagrid-export` in `/admin/leads?view_type=table`; the guard is `DataGrid::getExportPermissionKey()`, `crm-hb1`). Slice 2 **must render the export control whenever the permission is held** and keep the assertion green by rendering the control, never by weakening the test; (b) filter panel (913 lines + 2 inline Vue templates) is as big as the table itself — filter builders with date ranges, dropdowns, lookup search; (c) saved filters + mass actions are server features with their own payloads; (d) non-GET row actions need the confirm modal; (e) `DesignTokenGuardTest` scan roots + baseline decision (§A.1) lands in this slice; (f) the magic-AI upload control |
| Per-slice gate | D.3 + `make test` including `ExportControlPermissionTest` green **unmodified**, sorting/search/pagination/per-page/filter/saved-filter/mass-action/export each exercised against the real admin, 360px sticky identity column verified, and an `en` 1440 screenshot diffed against Twenty's measured DOM numbers (row 32, header 32, checkbox 32, padding 8, toolbar 39, header 48) |
| Stubbed | None accepted in this slice for features that exist on `main`; the only stub permitted is a *deferred* one: the column-settings persistence may read/write the existing per-user store through the existing endpoint rather than new UI plumbing |

### D.7 Slice 3 — Leads kanban, record view, create/edit

| Field | Value |
| --- | --- |
| Screens / routes | `admin.leads.index` (kanban, the default view), `admin.leads.view`, `admin.leads.create`/`.store`/`.edit`/`.update`, `admin.leads.stage.update`, `admin.leads.attributes.update`, the lead activities panel |
| Core view files | `leads/index/kanban.blade.php` (882) + `leads/index/kanban/{toolbar,filter,search,card-settings}`, `leads/view.blade.php` (145) + `view/{person,stages,quotes,products,attributes}.blade.php`, `leads/create.blade.php` (253), `leads/edit.blade.php` (229), 17 `components/attributes/edit/**` editors, `components/activities/**`, `components/shimmer/leads/**` |
| Kit components added | `RecordBoard` (+ `RecordBoardColumn` 200/150–400 with 17px padding-and-border, `RecordBoardCard`, drag), `RecordShowPage`, `UiSidePanel` (400 default, 320–600 drag), `RecordTimeline`, `UiFormLayout`, `UiTextInput`, `UiSelect`, `UiCombobox`, `UiTextarea`, `UiNumberInput`, `UiDatePicker`, `UiDateRangePicker`, `UiToggle`, `UiRadioGroup`, field components: `FieldText`, `FieldMoney`, `FieldDate`, `FieldNumber`, `FieldPercent`, `FieldRelation`, `FieldLink`, `FieldEmail`, `FieldPhone`, `FieldChip`, `FieldTag`, `FieldAddress`, `FieldAttachment` |
| Twenty source cloned | `record-board/*` (column 200, min 150, max 400, padding-and-border 17), `record-show/*`, `side-panel` (constraints 320–600/400; the token `--t-side-panel-width` 500 is the *max-width* of the panel's content column — state that reading in the slice report), `record-field/ui/components/{FieldInput,FieldDisplay,FormFieldInput}`, `OpenRecordIn` options (SIDE_PANEL \| RECORD_PAGE \| SPLIT_VIEW) |
| Effort | **XL** — 6–8 days. Three archetypes (board, record detail, form) in one slice because they share the lead entity |
| Risks | (a) 17 attribute editors are inline Vue each with its own lookup/AI logic; (b) kanban drag + AJAX stage updates must be re-proved after the draggable swap (`vuedraggable` is already a dep); (c) the record view spawns the side-panel-vs-page decision (§G.1) — slice 3 builds the **page** form and the **side panel container**, the panel's default opening behaviour is the operator's call; (d) the AI endpoint and its upload UI; (e) form validation (`vee-validate` already present) must produce the same error keys the server does — Arabic error strings come from the existing lang keys |
| Per-slice gate | D.3 + kanban drag persists a stage change (verified in the DB), a lead created and edited end-to-end, all 17 attribute editors rendered and one value round-tripped each, the record view's tabs, the activities panel add-note/add-file paths, and the mobile kanban column width behaviour at 360 |
| Stubbed | The lead's quotes tab and products tab may render read-only lists pointing at the old quote markup until slice 6; AI suggestions may stay behind a button that opens the old flow |

### D.8 Slice 4 — Contacts (persons, organizations)

| Field | Value |
| --- | --- |
| Screens / routes | `admin.contacts.persons.index`/`create`/`view`/`edit`, `admin.contacts.organizations.index`/`create`/`edit`, their attribute editors and organization relation |
| Core view files | `contacts/persons/index.blade.php` (360) + forms + view + attributes + organization; `contacts/organizations/index.blade.php` (51) + forms; `components/shimmer/contacts/**` |
| Kit components added | Reuse only, plus `UiIntegrationCard` if the Google export panel needs a card, `FieldAvatar`; the organizations screen is the first place the *old* datagrid include (`x-admin::datagrid`) is verified still working beside the new composite (§D.2) |
| Twenty source cloned | `record-table` reuse, `record-show` reuse; person/organization two-panel relation pattern from twenty-front's person show page |
| Effort | **M/L** — 3 days. Organizations first (the simplest screen in the admin), then persons |
| Risks | (a) the 360-line persons table has inline `v-persons` and a Google export polling loop; (b) duplicate detection / merge UI if present; (c) the include-site swap must not double-load both stylesheets' classes (§B.2 prefix rule) |
| Per-slice gate | D.3 + person CRUD round trip, organization CRUD round trip, the Google export flow's request shape unchanged, the two `ExportControlPermissionTest` persons assertions still green (the test drives `/admin/contacts/persons`) |
| Stubbed | The Google export "polling" UI may render its existing status text through a plain Blade block while its trigger moves to the new button |

### D.9 Slice 5 — Dashboard

| Field | Value |
| --- | --- |
| Screens / routes | `admin.dashboard.index`, `admin.dashboard.stats` |
| Core view files | `dashboard/index.blade.php` (206) + the 8 widget partials + 8 shimmer twins, `dashboard/pdf.blade.php` (469) |
| Kit components added | `UiPageLayout` (12 desktop / 1 mobile, margin 8, row 55), `UiWidget` + `UiWidgetGrid` (widget min sizes: aggregate chart 2×2, pie 4×4 min 3×4, bar 6×6 min 4×4, line 6×10 min 4×4, record table 6×6 min 4×3, standalone rich text 4×4 min 2×2, iframe 6×6 min 4×5, front component 8×8 min 4×4), `UiChart` wrapping chart.js, `UiEmptyState` reuse |
| Twenty source cloned | `dashboards/*` + `PageLayoutBreakpoints.ts` / `PageLayoutGridMargin.ts` / `PageLayoutGridRowHeight.ts` |
| Effort | **L** — 3 days |
| Risks | (a) the *only* 12-column layout that survives the Arabic ruling is this grid — but the mobile collapse to 1 column at the `MOBILE_VIEWPORT` breakpoint must be re-checked against our 360/768 widths; (b) chart.js theming must read `--t-*` colours (its canvas API cannot consume `var()`; resolve the computed value once on mount and re-resolve on theme change — the one documented "read a token with JS" exception); (c) the dashboard PDF is **not** a screen (§E.2) |
| Per-slice gate | D.3 + all 8 widgets render with real data for a seeded database, light/dark re-theme on toggle without reload, 360 shows a single column, and the dashboard PDF output byte-identical to `main`'s for the same data (the PDF is untouched by this slice) |
| Stubbed | Widget *resize/drag* is not in this slice (Twenty has drag-resize; slice 5 ships the measured grid at default sizes, and the resize behaviour is scheduled in §G.3's density/proposal if the operator wants it) |

### D.10 Slice 6 — Quotes (and the print surface)

| Field | Value |
| --- | --- |
| Screens / routes | `admin.quotes.index`/`create`/`store`/`edit`/`update`/`view`, quote print/PDF |
| Core view files | `quotes/index.blade.php` (89), `quotes/create.blade.php` (1001), `quotes/edit.blade.php` (1030), `quotes/pdf.blade.php` (679), `components/shimmer/quotes/**` |
| Kit components added | Quote builder: `UiFormLayout` reuse, `RecordTable`-style item editor (or a dedicated `QuoteItemTable` on the same geometry), `UiRowActions`, plus the shared `UiDatePicker`, `UiSelect`, `UiTextInput`; the quote *document* chrome as a print stylesheet (see §E.2) |
| Twenty source cloned | None for the quote document. The **builder** is a form + an editable item table on Twenty's record-table geometry (no new archetype invented) |
| Effort | **L** — 4 days (the two 1000-line builders are the cost; the three inline Vue components are the structure) |
| Risks | (a) 1001/1030-line views each with `v-quote`, `v-quote-item-list`, `v-quote-item` and money math (totals, discount, tax) that must not drift — the totals logic is in the existing inline templates and moves to the SFC verbatim, with a test asserting the same numbers for the same inputs; (b) the print surface has absolute mm widths summing inside 577pt (a measured fix, `crm-7d9`) — a print medium is not a 360px screen and must not be "made responsive"; (c) PDF logo resolution |
| Per-slice gate | D.3 + create/edit round trip with items/totals identical to `main` for a fixed fixture, the print output compared to `main`'s PDF at page level (same box widths, brand wordmark present), and the print view still 0-overflow at 1440 for the on-screen preview if one exists |
| Stubbed | Nothing deferred for behaviour; the PDF *chrome* may stay mPDF's existing markup in this slice if the print restyle is scheduled to slice 9 (§E.2 records that decision point) |

### D.11 Slice 7 — Activities, calendar, mail

| Field | Value |
| --- | --- |
| Screens / routes | `admin.activities.index`/`edit`/`store`/`update`, calendar, mail `admin.mail.index`/`view`/`store`/`update` and its IMAP actions |
| Core view files | `activities/index.blade.php` (1345), `activities/edit.blade.php` (464), `mail/index.blade.php` (745), `mail/view.blade.php` (2012), `components/activities/**` (`v-activity`, `v-calendar`, `v-activities`, `v-file-activity`, `v-note-activity`, `v-mail-activity`, `v-activity-participants`), `components/shimmer/{activities,mail}/**` |
| Kit components added | `ActivitiesCalendar` (vue-cal inside an island, themed on `--t-*`), `UiTabs` reuse, `RecordTimeline` reuse, mail reader: `UiSidePanel` reuse + `RecordShowPage` reuse, `UiSplitView` (a two-pane reader), `UiComposer` (the reply form's field shell), `UiAttachmentList` |
| Twenty source cloned | `record-show` + `side-panel` for the reader, the timeline, `Menu`/`Dropdown` for message actions, `ui/display/avatar` for correspondent rows. **No** Twenty calendar to clone — the calendar's chrome is designed from the kit's primitives on Twenty's spacing/radius tokens (§E.5) |
| Effort | **XL** — 6–8 days. Mail alone is the largest file in the admin and carries 9 inline Vue islands and 34 `view_render_event` hooks |
| Risks | (a) the 34 hooks in `mail/view.blade.php` are the admin's densest extension surface — a rewrite that drops them silently breaks extensions (§F.4 lists the rule and the exception table); (b) IMAP actions (reply, forward, mark, move) with the composer's drafts; (c) vue-cal's DOM is third-party: theming it means scoped overrides against its own classes, and it is LTR-built — the calendar's RTL must be checked cell-by-cell; (d) 1345 + 2012 lines in two files is a merge hazard for the branch — one writer, no parallel lane on this slice |
| Per-slice gate | D.3 + a note/activity created and shown in the timeline, calendar month navigation in RTL both ways, a mail opened, replied to (draft saved), and moved, and an extension can still hook all 34 mail events (asserted by a test that calls a listed event and sees the marker) |
| Stubbed | Calendar drag-to-create may stay disabled behind a flag if vue-cal's RTL drag behaviour cannot be verified in budget — reported as a stub, never silently dropped |

### D.12 Slice 8 — Settings (hub + CRUD), products, warehouses

| Field | Value |
| --- | --- |
| Screens / routes | `admin.settings.*`, `admin.configuration.*`, `admin.settings.{attributes,pipelines,sources,types,tags,roles,users,webhooks,workflows,data-transfer,locales,currencies,channels,email,warehouses}`, `admin.products.*` |
| Core view files | `settings/index.blade.php` + 43 files under `settings/**`, `configuration/**` (3), `products/**` (6), `components/shimmer/settings/**` |
| Kit components added | `UiSettingRow`, `UiIntegrationCard`, `UiTabs` reuse, `UiFormLayout` reuse, `UiPageLayout` reuse; the settings *shell* (a left rail + content on Twenty's page layout); `UiModal` reuse for confirmations; `UiDataTable` alias of the record table for small lists |
| Twenty source cloned | `settings/*` — Twenty's settings layout (a sectioned page with `SettingsPageContainer`, card-per-setting rows), `ui/layout/card`, `ui/display/*`. Twenty's settings CRUD is a first-class surface with the same tokens, so this slice is the easiest large one |
| Effort | **L** — 5 days, mostly mechanical (43 files, a handful of archetypes) |
| Risks | (a) the workflow builder and the web-form builder are the two genuinely complex forms — they may be split into their own follow-up beads inside the slice; (b) ACL matrix per settings page (bouncer) must be preserved; (c) 43 files is the widest diff in the branch — serialize |
| Per-slice gate | D.3 + one CRUD round trip per settings entity family, the ACL matrix compared item-for-item to `main`'s (`config/acl.php` derived), and the workflow/web-form builders opening and saving |
| Stubbed | Workflow graph editor and web-form visual builder may ship as restyled forms over their existing field sets, with the graph/visual builder scheduled as a named follow-up (they have no Twenty reference and a new interaction is out of this slice's scope) |

### D.13 Slice 9 — Web forms, installer, marketing, print/PDF, email chrome, design reference page

| Field | Value |
| --- | --- |
| Screens / routes | Public web forms (`packages/Webkul/WebForm`, 13 views) and their settings preview; the installer wizard (`packages/Webkul/Installer`, 7 views); marketing pages (`packages/Webkul/Marketing`, Brand overrides 4); quote/dashboard PDF chrome; the email layout; `/sijilna/design/tokens` replacement |
| Core view files | `packages/Webkul/WebForm/src/Resources/views/**`, `packages/Webkul/Installer/src/Resources/views/**`, `packages/Webkul/Marketing/**`, Brand overrides `web_form/**` (3), `installer/installer/index.blade.php`, `marketing/{layout,index,offer,contact}.blade.php`, `emails/layout.blade.php`, `quotes/pdf.blade.php`, `dashboard/pdf.blade.php`, `design/tokens.blade.php` (890) |
| Kit components added | Web-form *public* controls built on the kit's field primitives compiled into **their own** small bundle (the public form must not ship the admin's shell or its 2 278-line token file — a separate Vite entry in the Ui package, `form.css/form.js`, with the same tokens but only the field primitives); installer wizard chrome on `UiCard` + `UiButton` on Twenty tokens; `TwentyTokensReference` (the review page reading `getComputedStyle()` off `--t-*` in light and dark, replacing the `--sijilna-*` page) |
| Twenty source cloned | Nothing for installer/marketing/public forms — §E states the default approach. For the token reference page: Twenty's own storybook theme table is the model |
| Effort | **L** — 4–5 days, split across 4 small bundles |
| Risks | (a) **four separate build units** (WebForm's own layout, Installer's own layout, Marketing, and the Ui package) — each with its own `@tailwind`, each needing the same layer-unwrap and prefix decision, or the collision of §B.2 returns in a different package; (b) the installer runs **before** the application is installed: it cannot depend on a route or a DB, so its assets must be served from `public/` statically, and the wizard's JS must not assume `window.app`; (c) marketing is a design, not a clone — the brand palette applies here (§G.4 asks whether the clone's tokens reach the public pages at all); (d) the print chrome touches `quotes/pdf.blade.php`, a recorded core edit that already carries a measured fix — a restyle must not re-break the 577pt column sums |
| Per-slice gate | D.3 (for the admin-side screens) + each bundle's own build green, the web form submitted end-to-end from a public route in `ar` and `en`, the installer dry-run path (`scripts/provision-dev.sh --check-env` and an installer fence check) unchanged, the PDF compared to `main`'s at page level, the new token page rendering every `--t-*` in light and dark |
| Stubbed | Nothing |

### D.14 Order summary

`1 shell+auth` (with `1b` command search) → `2 shared datagrid + leads table` → `3 leads kanban/record/forms` → `4 contacts` → `5 dashboard` → `6 quotes` → `7 activities+mail` → `8 settings` → `9 web forms/installer/marketing/print/reference page`.

---

## E. Non-Twenty surfaces

Twenty covers datagrid lists, record detail, command search, kanban, dashboard and the settings CRUD pattern. It has **no** reference for: the installer wizard, quote/document print and PDF, marketing pages, public web forms, email templates, import tooling, the workflow builder, and third-party settings (WhatsApp, Google contacts). The default approach is the same everywhere and is stated once:

> **Default for every non-Twenty surface: extend the clone's primitives; take IBM Carbon as the secondary reference for anything structural (layout grids, focus order, table/print semantics, RTL rules, density); never import a fourth reference's visual language.** The primitives bound what a non-Twenty screen can look like: it may compose `UiCard`, `UiButton`, `UiTextInput`, `UiSelect`, `UiEmptyState`, `UiPageLayout`, `UiModal`, `UiStep` and the `--t-*` tokens, and it may not invent a colour, a radius, a font size, a spacing step, a shadow or a duration. A screen that needs something the kit does not have is a kit ticket first, a screen second. Feedback/search/empty states come from the kit; there is no per-surface state vocabulary.

Per surface, the one thing the default does **not** settle:

### E.1 Installer wizard

- It runs before the application is installed: no admin shell, no session, no route assumptions. It gets its own layout, its own Vite entry (in the Ui package, a separate input `installer.js`/`installer.css`), and its assets must be served statically from `public/sijilna-ui/build/installer.{js,css}` — no `@vite`, no `admin.layout` include, no config read from the DB.
- Chrome: a centred flow on `UiCard` (Twenty's login card is the closest shape), a `UiStep` progress indicator (Carbon's progress-indicator structure, Twenty's tokens for colour/type), and the field primitives. The installer's *existing* form posts, validation errors and fence behaviour are untouched — this is a chrome rewrite of 7 views.
- The branding banner is a user-facing surface in the rebrand scope ([rebrand-boundary.md](../../.agents/context/guides/rebrand-boundary.md)); the existing Brand override `installer/installer/index.blade.php` is rewritten in the same commit as its core twin.
- The destructive fence (`crm-rkf`) is in the controller, not the view — the rewrite must not add a confirmation path that bypasses it.

### E.2 Quote and dashboard PDF / print chrome

- Two different media. **Quote PDF** is mPDF-rendered (`quotes/pdf.blade.php`, 679 lines) with absolute mm widths summing inside 577pt and a brand wordmark chosen by direction. **The screen print path** is the browser's print of the print view. Neither is a responsive screen: the ruling that Arabic tables use wider minimum tracks (§C.4) does **not** apply to a 148mm A5 column — print keeps its measured mm widths.
- The clone's contribution to print is *token traffic only*: type family (`--t-font-family`), the Arabic floor (16px at print is not a thing — print sets pt; the Arabic rule becomes "Arabic faces at the body weight used in the document, no tracking"), colour (ink from the brand palette, not Twenty's ramps — a printed document is the brand's, §G.4), and the spacing rhythm. Layout stays the documented mm arithmetic.
- The restyle is a slice-9 deliverable and is **allowed to be a colour/type pass over the existing markup** if the mm layout cannot be reproduced through the kit; that is the one surface where "clone the geometry" is explicitly waived, and the waiver is recorded with the reason (mPDF has no grid, and the column sums are a paid-for fix).
- Dashboard PDF (`dashboard/pdf.blade.php`, 469 lines): same rule; its logo dependency is `DashboardController::getLogoDataUri()` (null unless the path is set and the file exists on the `public` disk), so a chrome rewrite must not touch that path.

### E.3 Marketing pages

- Not an admin clone. The marketing templates are a design surface in the brand palette with the approved tagline placement (login + transactional mail chrome only — the marketing layout is not a tagline carrier unless the operator says so; see [brand.md](../../.agents/context/operations/brand.md)). Twenty's tokens may supply type scale/radius/spacing if the operator wants one voice across product and site (§G.4 confirms), but the palette is the brand's.
- The 4 Brand override files (`marketing/{layout,index,offer,contact}.blade.php`) are the touted reality; the slice-9 rewrite edits them (and their core twins only if a core twin is actually served).
- Exposure: a marketing page is a public, unauthenticated surface. It must not link the admin's `ui.css`/`ui.js` entry; if it uses kit primitives it uses a `marketing.css` entry of its own.

### E.4 Public web forms

- Their own layout (`packages/Webkul/WebForm/src/Resources/views/components/layouts/index.blade.php`) and their own brand overrides; the form is rendered by the package, embedded in a host page. Same rule as the installer: a separate Vite entry (`form.js`/`form.css`) that carries **the tokens plus the field primitives only** — no shell, no island registry, no command menu, no table.
- This is also the one surface where a page is intentionally *not* full-admin-chrome: the clone's contribution is the control geometry (input heights, radius, focus ring, error state on `--t-*`), not a page layout.
- The public-form submission, validation and spam handling are untouched; the slice is a view rewrite of 13 files plus the two Brand overrides.

### E.5 Email templates

- Blade mail with no Vue — a chrome rewrite of `emails/layout.blade.php` (a Brand override) and the 4 mail views under `emails/`. Email clients do not support custom properties, display-p3, the squircle or flex/grid: **the clone's tokens are applied as literal values baked at render time** (a small Blade helper emitting the resolved colour/px), not as `var(--t-*)`. That is the one place token consumption is by literal, and it is recorded so a reviewer does not "fix" it.
- Tagline placement: mail chrome is one of its two approved homes.

### E.6 Settings CRUD, import tooling, workflow builder, third-party settings

- Covered by slice 8, on the Twenty settings pattern: a sectioned page (left rail or grouped cards on `UiPageLayout`), a `UiSettingRow` per setting (label + description + control, one row per value), forms composed from the field primitives, `UiModal` for confirmations, `UiEmptyState` for an empty list.
- The **workflow graph editor** and the **web-form visual builder** have no reference anywhere in the chosen set. They are explicitly *not* designed in this blueprint: slice 8 ships them as restyled forms over their existing field sets, and each gets its own follow-up bead with a design pass (Carbon as the structural reference for the two: a described list rather than a node canvas is a legitimate first answer).
- Data import (`admin.settings.data_transfer.*`) is a file-input + mapping table + progress view on the kit; the mapping table uses the record-table geometry for its header row.

### E.7 Data-heavy screens beyond the CRM six (calendar, mail, quotes)

Settled by §D, not a fog item: all three are inside the clone (slices 6 and 7), with the calendar's chrome designed from the kit's primitives because Twenty has no calendar. The one piece deliberately outside the clone is the workflow **graph** canvas — if the current builder has one, it is an island that keeps its own rendering until a later design pass; the blueprint does not pretend Twenty solves it.

---

## F. Rollout, branch and gate mechanics

### F.1 Branch model

- One long branch, **`design/twenty-rebuild`**, cut from `main`. `main` receives only normal fixes; the old design and `crm-7qu`'s token layer stay on `main` untouched, so the two token worlds never mix (`crm-s76s`).
- Slices land **inside the branch** as their own commits (a slice per bead, one merge into the branch at the end of each slice, each keeping the branch suite green and the slice's screens verified in Chromium). The final swap is one merge to `main` with the full gate (§F.5).
- No per-client flag, no parallel run, no shim for old markup: the old markup is deleted as each screen lands. Consequence accepted by the operator: while the branch runs, `main` shows the old design.

### F.2 Worktrees, one writer, scratch

- **One working tree is the default.** Parallel writers only in isolated worktrees (`spawn_crewmate({branch})`), and only for slices with disjoint file sets. Slices whose files overlap the shell or the datagrid cannot run in parallel with each other at all.
- **A rebuild worktree copies `vendor/`, `.env` and `node_modules` — never symlinks.** This checkout is an NTFS `fuseblk` mount where everything reports mode 777 and `core.filemode` is false; a symlinked `vendor/` or a shared `node_modules` across worktrees produces phantom diffs and, worse, a shared `public/admin/build` or `public/sijilna-ui/build` that two lanes overwrite. Copy them.
- `npm run build` (Ui and Admin), `php artisan migrate`, `./vendor/bin/pint` and the VR baseline recapture never run in two lanes at once; the Ui build output is shared state even when the blade edits are disjoint.
- Scratch: `/var/tmp/pi-scratch/<runId>-<purpose>/`, never `/tmp` (bounded 2 GiB tmpfs), removed when the lane finishes. Every brief for a slice carries that rule, the expected runtime and the output path.
- The committed bundles (`public/sijilna-ui/build/**`, and `public/admin/build/**` when a slice touches it) are committed in the same commit as the blade or SFC change that needs them; per [assets-and-bundles.md](../../.agents/context/guides/assets-and-bundles.md), a failed Vite build deletes a tracked bundle, so the slice copies the directory aside before building and restores from `HEAD` on non-zero exit.
- `pint` runs on any PHP file the slice touched (a slice that only adds a Blade component to the Ui package still touches a provider namespace or a view; run it when in doubt).

### F.3 Visual baselines on the branch

- `main`'s 72-cell matrix (`packages/Webkul/Admin/tests/e2e-pw/visual`: 13 surfaces × `ar` × 360/768/1440 × light/dark, plus its coverage ledger) is **not** refreshed per slice, and it is never touched on `main` while the branch runs. The branch carries its own slice screenshots per §D.3.
- At the end of the branch the whole VR set is **recaptured on the branch**: `npm run vr:baseline` (`--update-snapshots`) after the last slice, `npm run vr:compare` green, and `npm run vr:coverage` (`check-coverage.mjs`) showing no orphan baseline and no unphotographed surface. The matrix's shape (13 surfaces) is expected to stay; surfaces the clone adds (a command-menu capture, a kanban drag state) are added in that same commit with the reason in the message.
- The `surfaces.ts` contract survives: locale asserted (never pinned), dark mode via the `dark_mode` cookie, widths a surface does not have declared rather than faked, `max-lg:hidden` surfaces declaring their widths.

### F.4 The 207→272 views, the 47 shimmer twins, and the extension hooks

- **Views**: the 272 blade files are the counter (§A.2). They are rewritten in place, one slice at a time, keeping every Blade view name, every controller, every route name and every AJAX endpoint. A slice's diff is blade + SFCs + bundle; a controller change is a signal the slice drifted.
- **Shimmer twins**: each rebuilt screen ships its rebuilt loading state in the same commit. The shimmer block geometry must match the rebuilt row/column/card geometry (a 32px row's shimmer is a 32px band, not 40px). A slice that leaves an old shimmer under new markup is not done. The 47 files under `components/shimmer/**` are deleted as their screens retire; the count on the branch goes to zero, and "zero shimmer files left" is part of the final swap's evidence.
- **`view_render_event` hooks (1125 across the admin, 34 in `mail/view.blade.php` alone)**: the default is **preserve at the equivalent position** — an extension listening to `admin.leads.index.header.right.after` still finds it in the rebuilt header. Where a rebuilt layout has no equivalent position (a hook that fires inside markup that no longer exists, e.g. inside the old datagrid's `v-datagrid` template), the slice **lists the hook and its replacement in the slice report** and the branch keeps an exception table `docs/design/twenty-hook-exceptions.md` (one row per retired hook: name, why no equivalent, what an extension should listen to instead). No hook is dropped silently, and a hook that still has an equivalent keeps its exact name. A slice's gate includes a test that fires the listed events and observes the marker — the same test shape the mail slice gate already names (§D.11).

### F.5 The final swap

One merge `design/twenty-rebuild` → `main`, with the full gate on the merged result, in this order:

1. `cd packages/Sijilna/Ui && npm ci && npm run build` (exit 0, summary line) and, if Admin assets changed, `cd packages/Webkul/Admin && npm ci && npm run build`.
2. `make test` — full Pest suite against `sijilna_test`, green, no skipped/weakened test; the `crm-7qu`-era tests that asserted old design surface (e.g. a token-layer assertion, `DesignTokenGuardTest`'s old baseline) are either re-pointed or retired, each retirement listed.
3. `./vendor/bin/pint` — green.
4. Playwright e2e (`packages/Webkul/Admin/tests/e2e-pw`) — green, with the VR matrix recaptured on the branch (§F.3) and both the recapture and the comparison in the merge commit's evidence.
5. Live check on `http://127.0.0.1:8002` — real login, real navigation through every slice's headline screen, HTTP 200 codes asserted (not assumed), `make status` for table counts and container state.
6. `scripts/design-token-guard.php --write-baseline` — whichever outcome §A.1 chose for the guard: re-pointed (new baseline committed, guard green) or retired (test file deleted, reason recorded in [rebrand-boundary.md](../../.agents/context/guides/rebrand-boundary.md)).
7. Zero housekeeping left: no `.hot` in `public/`, no `components/shimmer/**` file without a matching rebuilt screen, no `v-`-prefixed inline registration in a rebuilt view, CHANGELOG entry for the rebuild.
8. The accumulated record: the branch's slice reports (screens + screenshots + tests + stubs), the hook exception table, and the final list of stubs the operator accepted.

### F.6 Upgrading an in-flight client instance

Consequence of the big-bang choice, stated so nobody is surprised: there is no per-client flag. A client instance takes the swap through the normal deploy path (assets rebuilt and committed, `storage/installed` respected, no `migrate:fresh`, no installer re-run). No database migration is required *by the design*, since the rebuild is views + assets; any slice that wants a new column or settings key must declare it as its own additive migration with a backfill in the same slice, never as an assumption of the redesign.

---

## G. Remaining fog — each a proposal, operator to confirm

The map's "Not yet specified" items are answered here as **proposals** only. Everything before this section is decided.

### G.1 Shell and navigation model — PROPOSAL (operator to confirm)

**Twenty's actual behaviour (measured):** a left navigation drawer at 180–350px with a 220px default and a 48px collapsed rail, collapsing to a hamburger-opened overlay on narrow screens; a 48px `AppHeader` row above a **39px** `TopBar`; records open in a **side panel** (constraints 320–600, default 400; the `--t-side-panel-width` token is 500px as the content column's max) or as a full page or in split view (`OpenRecordInOptions.SIDE_PANEL | RECORD_PAGE | SPLIT_VIEW`); global search and the command palette sit in the shell, and the command menu is the keyboard entry point. Twenty's navigation is record-object oriented (a drawer entry per object, a favourite section, a workspace switcher), not CRUD-panel oriented.

**Proposal.** Build the shell as Twenty's: `UiAppShell` = 48px header (brand mark, workspace, command-search trigger, notification and quick-create icons, avatar menu), a 39px `TopBar` beneath it once a section is open (context title + actions), and `UiNavigationDrawer` at 220px / 48px collapsed, drag-resizable 180–350, persisted in a `sidebar_width` cookie the way `sidebar_collapsed` is today. Mobile (<768): the drawer becomes an overlay; the sticky identity pattern from §C.4 covers tables. Adapt Twenty's *object* semantics to Sijilna's sections (leads, contacts, quotes, activities, products) plus a settings group, driven by the existing ACL/permission loop that builds the nav today — no new menu source of truth. **Records open as full pages by default in slice 3** (`RECORD_PAGE`), because the admin's today-behaviour is page navigation and the side panel would change every URL contract; the `UiSidePanel` container ships in slice 3 so a later decision can flip the default to side panel without new layout work. The command menu (`⌘K` / `⌘/`) is slice 1b. The Arabic shell: `dir="rtl"` flips the drawer to the inline-start side and the physical `-4px` sidebar shadow mirrors explicitly (§C.1).

### G.2 Motion and interaction feel — PROPOSAL (operator to confirm)

**Twenty's measured motion scale:** 75 / 150 / 300 / 1500 ms (`--t-animation-duration-instant/fast/normal/slow`), used as: 75ms for state colour changes, 150ms for dropdown/popover/menu open and modal fade, 300ms for panel and drawer slides and the theme transition, and 1500ms reserved for the slow-tier shimmer/pulse loops (the shimmer's `.light-shimmer-bg` cadence, not a transition).

**Proposal.** Adopt those four as the only motion values in the kit — a component with any other `transition-duration` fails review. Open/close: opacity + 4px translate on the inline axis for popovers (150ms), translate on the inline axis for `UiSidePanel`/drawer (300ms), no scale. Kanban drag: use the real draggable ghost with a 150ms settle on drop and **no** drop animation beyond the settle. Reduced motion: `@media (prefers-reduced-motion: reduce)` zeroes durations and removes non-essential transforms; that is a kit-wide rule, not per component. RTL: any translate is `translate: calc(var(--si-dir) * 4px) 0` with `--si-dir: 1 | -1` set under `[dir]`, so a popover's direction never needs a second rule.

### G.3 Density and keyboard-first patterns — PROPOSAL (operator to confirm)

**Twenty's measured baseline:** one density — row 32, header 32, cell padding 8, control heights from the spacing scale; no density preference in the product. Its keyboard model is the command menu plus per-component `focus-visible` rings; it has a documented focus-ring treatment in its tokens (`--t-border-color-…`/accent) rather than a custom one.

**Proposal: ship one density (Twenty's 32px rows), do not add a compact/comfortable toggle in the rebuild.** The Arabic floor (§C.2) leaves 4px of vertical slack in a 32px row at 16px/1.5 — a *taller* density (44/48px) is the only one that is physically possible for Arabic anyway, so a two-density toggle would be "Twenty's row" vs "Arabic-comfortable row", a per-user accessibility preference rather than an aesthetic one. Do it as **one** kit token (`--sijilna-ui-row-height`) that a user setting can raise to 44px in slice 8's settings, defaulting to 32. Keyboard-first: every island is tab-reachable in DOM order, `Escape` closes the top layer and returns focus to the trigger, the command menu is the global shortcut, `ArrowUp/Down` traverse the palette and menu items, `Enter` commits, sorting spokes (`Space`/`Enter`) work on header cells, and the row-selection model supports `Space` + `Shift`-range (an accession pattern for mass actions). RTL shortkeys never assume `ArrowLeft` is "previous" — previous/next is bound to `ArrowRight/ArrowLeft` *by direction*, i.e. swapped under `[dir="rtl"]`, named in code as `dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight'`. None of this is a new engine: it is the kit's tabindex/aria contract plus the focus-trap the command menu needs anyway.

### G.4 White-label survival — PROPOSAL (operator to confirm)

**What exists:** per-client palette today is one key, `general.settings.menu_color.brand_color` (seeded from `SIJILNA_BRAND_PRIMARY_COLOR` through `PrimaryScale`, OKLCH-derived into the `--sijilna-primary-*` ramp, refusing the whole derivation on a contrast failure) plus `admin_logo`/`favicon` rasters served from config. See [white-label-palette.md](../../.agents/context/guides/white-label-palette.md) and [brand.md](../../.agents/context/operations/brand.md).

**Proposal: the per-client palette survives by writing Twenty's accent family, not by layering a second token world.** A small `--t-accent-accent1..12` derivation overrides the brand anchor, computed the same way current `PrimaryScale` computes its ramp — OKLCH ramp from the single anchor, contrast-checked against `--t-font-color-inverse`, refusing the whole derivation on failure — emitted as a **separate stylesheet appended after `ui.css`** (:root-level, `:lang` untouched) so the shipped Twenty values remain the defaults and a client with no override gets exactly the clone. Do **not** re-derive Twenty's neutral ramps: a client palette recolours the accent/action family and the brand mark only, which is what today's `brand_color` does in substance. Implementation in slice 8: rename nothing in the settings UI (`brand_color` key stays), move the derivation to emit `--t-accent-*`, keep the contrast refusal. Every `--t-tag-*` pair stays Twenty's — a tag's tone is semantic (state), not brand. The public marketing pages remain brand-palette (§E.3) unless the operator says the site should read as the product's tokens too; the proposal here is "admin = Twenty tokens + client accent, site = brand palette", and the operator confirms or rejects the split.

### G.5 Accessibility standard and keyboard operability — PROPOSAL (operator to confirm)

**What exists:** beads `crm-lts2` and `crm-w9i4` are done; only `crm-bo4q`'s browser audit remains (`crm-42p8` added grid `columnheader`/`aria-sort` semantics to the legacy datagrid and keyboard-operable action controls to its settings card copies); the shipped shell already has a skip link, a doubled focus ring (`:focus-visible{outline:2px solid #fff;box-shadow:0 0 0 4px var(--brand-color)}`), a ring for peer-checkbox icons, and a revealed-on-focus edit pencil — all from `crm-uk0` in `components/layouts/index.blade.php`.

**Proposal: the rebuild's standard is WCAG 2.2 AA, asserted on the rebuilt screens, and the clone inherits the existing mechanisms rather than re-litigating them.** Concretely: the skip link and focus ring are re-expressed on `--t-*` (the ring must stay *doubled* — white inner + accent outer — because Twenty's own ring is a single accent ring and its accent is too light against our dark surfaces; this is the one deliberate deviation from the token, recorded in `UiFocusRing`'s comment); `:focus-visible` is the kit's single ring definition; every icon-only control has `aria-label` from a `trans()` key; modals/panels/palettes have `role="dialog" aria-modal="true"` + a focus trap + focus restore; tables are a real `<table>` with `<th scope="col">` and `aria-sort` on the sorted column (Twenty's record table is a div grid — we keep its *geometry* and use the semantic table inside it), the checkbox-all carries `aria-checked="mixed"` for the indeterminate state; the calendar's cells are labelled with the full date and its grid has `role="grid"`; contrast is checked against the token pairs actually shipped in `:lang(ar)` and light/dark (the clone's ramps are not all AA — any pair used for body text must be, and a pair that measures under 4.5:1 needs the token swapped, recorded). Target size 2.2's 24×24 minimum: table checkbox column is 32 wide so the hit target is fine; the *icon-size* 14px default is a glyph size, not a target size — the button around it must be ≥24px. The four existing accessibility beads are re-scoped per slice (each slice's gate includes **its screens'** a11y checks; the beads' acceptance criteria are translated into per-slice checklist rows rather than a single end-of-branch audit, because a single audit at the end of a 9-slice branch is how accessibility work gets dropped).

### G.6 Performance budget — PROPOSAL (operator to confirm)

**Measured today's shape (nothing measured of the *new* bundles yet):** the old Admin entry is one Vite build with four inputs (app.css, app.js, chart.js, echo.js) and every page loads the whole shell app plus the icomoon font. The new design's one real risk is exactly the one §B.2 designs away: a 2 278-line token stylesheet (≈ 100 KB of custom properties) loaded on every page, plus one JS entry.

**Proposal — numbers to gate on, measured on the rebuilt leads table at 1440 `ar` light on the local server, cold cache, throttled to a 4× CPU / "Fast 3G" profile:**

| Budget | Target | How the kit gets there |
| --- | --- | --- |
| `ui.css` (uncompressed on the wire, brotli) | ≤ 45 KB per page | one stylesheet; Tailwind content globs = `js/**/*.vue` + `views/**/*.blade.php` so utilities are emitted only when a rebuilt template uses them; the tokens file is CSS custom properties, and unused *token families* (30 tag pairs, illustration/code colours, 30 ramps × 12) may be trimmed at build time **only** by a recorded build step that keeps every `--t-*` a component in the kit actually reads (`grep -o 'var(--t-[a-z0-9-]*' resources`) — never by hand-editing `twenty-tokens.css`'s values |
| `ui.js` per island (brotli) | ≤ 20 KB for the record table, ≤ 120 KB total JS on the leads page | code-split island registry; `vue` is already a dep, not a second runtime; no lodash/moment/chart on the table page (chart.js loads only on the dashboard) |
| Fonts | Arabic face ≤ 4 woff2 files, ≤ 25 KB each (subset), 500 preloaded; no Latin Plex | `unicode-range` Arabic blocks (§C.6); Inter stays local and already shipped |
| First contentful paint (leads table) | ≤ 1.2 s on the throttled profile; table rows visible ≤ 2.0 s | server-rendered shell + Blade page header; the island's first fetch is the existing JSON endpoint (no waterfall) |
| CLS | ≤ 0.05 | the row height token reserves rows; shimmers match geometry (§F.4); the toolbar height (39px) is fixed |
| Requests | ≤ 5 documents/scripts/styles/fonts on the table screen | `@once` dedupe, one CSS, one JS entry + one chunk, fonts | 

The budget is measured by a Playwright performance trace in the e2e suite and reported per slice; a slice that regresses a budget line must fix it or record the accepted overage in its report. This is a **proposal** — the numbers above are the assistant's, the operator sets or ratifies them.

### G.7 How deep the clone goes on the non-CRM surfaces — PROPOSAL (operator to confirm)

**Proposal.** Depth is capped by §E's default: a non-Twenty surface gets Twenty's **primitives and tokens**, not Twenty's **layout stories**. The installer gets the login-card shape (its closest Twenty analogue) and stops there; the quote document keeps its print geometry; marketing keeps the brand palette; the web form gets the control geometry. This is what keeps the effort estimate in §D finite — the alternative (designing nine new surfaces' layouts from scratch) is a separate project, not this map.

---

## H. First-slice bootstrap note (what the prototype gives, what it costs to redo)

### H.1 What carries over from `proto/twenty-datagrid` (`7e7b7591a`), do not redo

- **The package existence, autoload and provider wiring**: `packages/Sijilna/Ui` with PSR-4 `Sijilna\Ui\` in `composer.json`, `UiServiceProvider` in `bootstrap/providers.php`, `loadViewsFrom(..., 'sijilna-ui')`. Copy the two-line core edit; it is the same class of recorded edit as `BrandingServiceProvider`.
- **The token file**: `resources/assets/css/twenty-tokens.css`, 2 278 lines, `--t-*` names, light on `:root`/`.light`, dark `.dark`, display-p3 values, the squircle `@supports` block, the Inter + IBM Plex Sans Arabic stack. Copy file-as-is and then apply the two documented changes: **unwrap the two `@layer twenty-ui` wrappers** (§B.3) and move the Arabic rules out into `sijilna-arabic.css` (§C). Write `PROVENANCE.md` with the source URL/commit and the unwrap diff.
- **The SFC decomposition and names** as the starting point for the composite: `SijilnaDatagrid`, `RecordTableRow`, `RecordTableHeaderCell`, `RecordTableCell`, `RecordTableCheckboxCell`, `TagChip` → `UiTag`, `DatagridToolbar`, `DatagridPagination`. Their `<style scoped>` token-CSS discipline is a good template for component classes; their *file structure* becomes the kit's (`resources/js/components/`).
- **The measured DOM facts** (row 32, header 32, checkbox 32, padding-inline 8, toolbar 39, page header 48, chip 16/500 in `ar`, `corner-shape: superellipse(2.2)`, display-p3 background) and the **measurement harness** that produced `crm-3hfm-proto-measurements.json` + the 12 screenshots — the slice-2 gate re-runs it.
- **The Blade-side seam**: the `leads/index.blade.php` page-header rewrite (48px header + view switcher + create button) and the `leads/index/table.blade.php` island host with `@push('styles')`/`@push('scripts')`. Slice 2 generalizes it to `<x-sijilna-ui::island>` (§B.2) and slice 1's `UiPageHeader` becomes the one implementation of that 48px header for all screens.
- **Vendor/uuid**: `composer.json` PSR-4 line and the `package.json` shape.

### H.2 What must be redone under the own-Tailwind-build ruling (do not copy)

- **The Vite config's role.** The prototype's build has no Tailwind at all and its "palette driven by `--t-*` tokens" is done by hand in scoped CSS. The kit's config is a proper Tailwind build: `prefix: "tw-"`, `content: ["./resources/js/**/*.vue", "./resources/views/**/*.blade.php"]`, `darkMode: "class"`, theme keys mapped onto `--t-*` (`colors` → `var(--t-background-primary)`, `fontFamily.sans` → `var(--t-font-family)`, `borderRadius.{xs,sm,md,lg,xl,xxl,pill}` → `var(--t-border-radius-*)`, `spacing` 0–32 → `var(--t-spacing-N)`, `duration.{instant,fast,normal,slow}` → `var(--t-animation-duration-*)`, `fontSize.{xxs,xs,sm,md,lg,xl,xxl}` → `var(--t-font-size-*)`) plus `postcss.config.js` (tailwindcss + autoprefixer from the Admin node_modules copy).
- **The styling approach.** The prototype's no-Tailwind, scoped-CSS-only method is **not** the route (ruled, §A.4). Its *component classes* (`.t-datagrid`, `.t-cell`, …) are worth keeping as the semantic layer; its *absence* of utilities is not, and its Arabic restatement list (`[lang="ar"] .t-datagrid .t-cell-text, …` for 20 selectors) is replaced by the `:lang(ar)` token restatement in §C.2. Delete the restatement block when `sijilna-arabic.css` lands.
- **The label plumbing.** Delete the inline `ar`/`en` string literals and the `data-labels` JSON blob (§B.6); labels come from `trans()` through the island config script.
- **The mount timing.** Replace `load` + `requestAnimationFrame` with the `sijilna:layout-mounted` contract (§B.6); keep the `el.__` guard idea for idempotency.
- **The stubs, which are slice 2's actual work**: filter panel, column settings, mass actions, export modal, non-GET row actions, cell-type dispatch (the prototype's `INDEX_TYPES` maps column *index* names — replace with the server's `Column::getType()`/metadata; see [datagrid-column-seam.md](../../.agents/context/guides/datagrid-column-seam.md) for the one-place-a-record-becomes-a-cell rule and the money `bdi` shape that must survive), absence of sticky columns (now §C.4's phone pattern), and absence of shimmer.
- **The two failing assertions**: `tests/Feature/Security/ExportControlPermissionTest.php:75` and `:83` render `/admin/leads?view_type=table` and expect `<v-datagrid-export` in the markup (the export control is `components/datagrid/export/index.blade.php`, gated by `DataGrid::getExportPermissionKey()`, `crm-hb1`). The prototype stubbed the export control, which is why they failed. **Slice 2 must render the export control whenever the permission is held** — the fix is the control, never the test: `make test` must be green with the file unmodified, and `git diff main -- tests/Feature/Security/ExportControlPermissionTest.php` on the branch must be empty. If a test *has* to change because its assertion names old markup, it changes by asserting the new markup's equivalent (e.g. the export menu host) with the permission matrix unchanged, and the diff is called out in the slice report.
- **The 48px header at 360.** The prototype's page header measured 129.6px tall at 360 (it wrapped). `UiPageHeader` must be a two-row-capable mobile header whose height at 360 is ≤ 56px (§C.7 gate asserts it) — do not carry the prototype's wrap.
- **Departments the prototype never touched that slice 2 inherits**: `DesignTokenGuardTest` scan roots (§A.1), the `ui.css` layer order (§B.3), the `tw-` prefix (§B.2), and the `PROVENANCE.md` record.

### H.3 The prototype branch itself

`proto/twenty-datagrid` (`7e7b7591a`) stays where it is, for review, and is **not merged** into `design/twenty-rebuild` or `main` (ruled). Slices copy what §H.1 lists by reading the branch — `git show proto/twenty-datagrid:packages/Sijilna/Ui/...` — and each copied file gets the §H.2 changes before it is committed to the rebuild branch. The prototype's five worktree/screenshot paths remain its evidence; nothing under `/var/tmp/pi-scratch/crm-3hfm-*` is a build input.

---

## Recorded contradictions in the source notes

Written down so no later reader "corrects" the blueprint back to them:

| Where | Says | Measured / correct |
| --- | --- | --- |
| `crm-vuhw`, [design-clone-plan.md](design-clone-plan.md) §3, task brief | 207 core views / 16 Brand overrides / ~45 shimmer twins / 73 VR cells | 272 / 19 / 47 / 72 cells (13 surfaces) on `main` at `041c77c57` (§A.2) |
| `crm-vuhw` | mail has ~40 `view_render_event` hooks | 34 in `mail/view.blade.php` (1125 across the admin) |
| `crm-vuhw` | "inline Vue templates in Blade" | 131 blade files call `app.component(` — the count that matters for slicing |
| `crm-7xee` | `--t-side-panel-width` 500px **vs** `SIDE_PANEL_CONSTRAINTS.default` 400px | both real: 500px token, 400px default state constraint; slice 3 pins the reading in its report (§D.7) |
| `crm-7xee` | checkbox column 32 (token) **vs** 28 (source constant) | both real; the prototype took the token as source of truth and measured 32px rendered — the kit keeps the token |
| `crm-7xee` | "no Arabic/RTL anything in Twenty"; earlier release-note claim of Twenty 2.40.0 RTL mirroring | claim stayed unverified in source — the Arabic layer is ours regardless |
| task brief | "IBM Plex Sans Arabic appended to Inter" (decision 5) | the *stack* is decided; the *file* is not in the repo — slice 1 must ship the woff2 (§C.6) |
| `crm-3hfm` | Tailwind "carried" the component shape | it did not: Tailwind 3.4 emits no `@layer` so unlayered preflight beat Twenty's layered tokens; the ruling moved styling to the Ui package's own build (§B.3) |
| `crm-3hfm` | 104px min column "matched Twenty" | it matched Twenty's *English* grid and truncated Arabic 16px dates/money; the ruling supersedes it (§C.4) |
| `crm-s76s` | "73 current cells retire/re-baseline on the branch" | the matrix is 72 cells / 13 surfaces today (§F.3) |
| `crm-bi9f` | "207 core views in place" | 272 files (§A.2); the count does not change the in-place decision |

---

## Verification

- Every relative link in this file resolves to a tracked file on `main`; the check is `grep -oE '\]\([^)#]+\)' docs/design/twenty-clone-blueprint.md` extracted and tested for existence from `docs/design/`.
- Code spans naming prototype paths (`packages/Sijilna/Ui/resources/js/components/*.vue`, `packages/Sijilna/Ui/resources/assets/css/twenty-tokens.css`, `public/sijilna-ui/build/*`) are **not** links: those files live on `proto/twenty-datagrid` at `7e7b7591a`, not on `main`.
- Everything stated as a measured number carries the command that measured it (§A.2) or the ticket it was recorded on (`crm-7xee`, `crm-3hfm`, `crm-vuhw`).
