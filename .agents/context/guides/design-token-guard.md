<!-- Context: guides/design-token-guard.md | Priority: high | Version: 1.0 | Updated: 2026-12-20 -->

# Design-token guard

A new hardcoded colour outside the token stylesheet fails the test suite. The guard is
`tests/Feature/DesignTokenGuardTest.php`; the scanner it loads is
`tests/Support/design-token-guard.php`; the working CLI is `scripts/design-token-guard.php`; the
baseline is `tests/Fixtures/design-token-baseline.json`. The human design-system document is
[../../../docs/design/design-system.md](../../../docs/design/design-system.md).

## Key points

- **One source of truth for the counts.** The Pest test and `--write-baseline` load the same pure-PHP
  scanner, so the baseline writer and the assertion cannot disagree. No DB, no browser.
- **The baseline is a ceiling, not an equality.** For every `pattern -> file` entry the measured
  count must be <= the baseline count; deletions are always allowed and new files start at 0. A new
  occurrence fails naming the pattern, file, measured count and allowed count.
- **Patterns are disjoint**: an inline `style` attribute claims its value first, then an arbitrary
  colour utility claims its class token, then the remaining literals fall to the file pattern.
  Comments (Blade `{{-- --}}`, HTML `<!-- -->`, CSS/JS `/* */`) are stripped before counting.
- **Every baseline file needs a non-empty reason.** `--write-baseline` preserves the `reasons` map and
  exits 1 while a counted file has none; the Pest test fails too. An exception cannot enter
  unjustified.
- **Mapped palette families come from `packages/Webkul/Admin/tailwind.config.js`.** Mapping a family
  there is what lets its utilities through; the seven stock families the map leaves out are
  `amber`, `emerald`, `teal`, `indigo`, `fuchsia`, `stone`, `zinc`.

## What the guard scans

| Pattern | Scope | Catches | Baseline (files / occurrences) |
| --- | --- | --- | --- |
| `arbitrary-color-utility` | three view roots + committed stylesheets | any colour utility with a literal in brackets: `text-[#123456]`, `bg-[#...]`, `border-[rgb(...)]`, `fill-[...]`, `ring-[...]`, `shadow-[... rgba(...)]`, `@apply bg-[#...]` | 14 / 22 |
| `unmapped-palette-utility` | three view roots + committed stylesheets | stock Tailwind palette families the map does not define (`amber`, `emerald`, `teal`, `indigo`, `fuchsia`, `stone`, `zinc`), any shade, variant or opacity | 1 / 2 |
| `inline-style-color` | three view roots | hex or non-token `rgb()`/`hsl()`/`oklch()` inside a `style="..."` or `:style="..."` attribute; `rgb(var(--...))` token channels are not flagged | 7 / 16 |
| `view-color-literal` | three view roots | any remaining colour literal in a view: PHP/JS strings, `<style>` blocks, chart arrays, SVG attributes | 26 / 193 |
| `stylesheet-color-literal` | committed stylesheets | any hex (3-8 digits) or non-token `rgb()` literal in a stylesheet outside the token layer | 5 / 783 |

Scanned scope: `packages/Webkul/Admin/src/Resources/views`, `packages/Sijilna/Brand/resources/views`,
`packages/Webkul/WebForm/src/Resources/views`, `packages/Sijilna/Ui/resources/views` and
`packages/Sijilna/Ui/resources/js` (`.blade.php`, `.php`, `.vue`, `.js` — 337 files at landing), plus
every committed `*.css` from `git ls-files` except the two token sheets
(`sijilna-tokens.css`, `twenty-tokens.css`) and generated bundles under `public/*/build/`
(10 stylesheets at landing).

**Not scanned** (honest scope limits): JS asset files under `Resources/assets/js/**`, PHP classes
under `app/` or `packages/*/src`, built bundles, CSS named colours (`color: red`), and colours
stored in the database or configuration. Review covers those.

## Reacting when the guard fires

1. Read the failure line: it names the pattern, the file, the measured count and the baseline
   ceiling (`arbitrary-color-utility: path has 2, baseline allows 0 (+2)`).
2. Replace the literal with the token role: a mapped utility (`bg-gray-100`), a token arbitrary
   utility (`bg-[var(--sijilna-surface-canvas)]`), or a `var(--sijilna-...)` /
   `rgb(var(--sijilna-...-rgb))` reference. Look the role up on `/sijilna/design/tokens` or in
   [palette-token-map.md](palette-token-map.md).
3. Re-run `./vendor/bin/pest tests/Feature/DesignTokenGuardTest.php`. If the count dropped below
   the baseline, run `php scripts/design-token-guard.php --write-baseline` to shrink the ceiling,
   commit the baseline with the change and drop the stale row from the table below.
4. If the colour genuinely cannot move (transactional email HTML, mPDF print template, a stored
   palette, a core stylesheet awaiting its own bead), justify it below and regenerate.

## Justifying a new exception

1. Add a one-line reason for the file to the `reasons` map in
   `tests/Fixtures/design-token-baseline.json` (the baseline writer preserves it).
2. Add a row for the file to the table in this guide with its pattern counts and the same reason.
3. Run `php scripts/design-token-guard.php --write-baseline` (exit 0 when every counted file has a
   reason; it rewrites counts and keeps reasons).
4. Add the reason to the residual summary in
   [../../../docs/design/design-system.md](../../../docs/design/design-system.md) if it is a new class
   of exception.
5. Commit the baseline change with the code that needs it; an exception without a reason fails the
   guard test.

## Commands

```bash
php scripts/design-token-guard.php                    # check: exit 1 on unbaselined literal or missing reason
php scripts/design-token-guard.php --write-baseline   # rewrite counts, keep reasons; exit 1 while a reason is missing
./vendor/bin/pest tests/Feature/DesignTokenGuardTest.php --compact
```

## Current baseline: 43 files, 1,016 occurrences (documented below)

The 1,016 occurrences are 22 arbitrary utilities + 2 unmapped-palette utilities + 16
inline-style colours + 193 view-colour literals + 783 stylesheet literals. Of the
stylesheet literals, 728 sit in the verbatim Twenty token sheet (`twenty-tokens.css`) and
55 in the five legacy stylesheets; the rebuilt Ui kit stylesheets (`sijilna-arabic.css`,
`components.css`) carry 0 colour literals and read `--t-*` / `--si-*` tokens only.

| File | Counts by pattern | Why it stays |
| --- | --- | --- |
| `docs/sales/html/print.css` | stylesheet-color-literal x15 | Static sales-document print stylesheet under docs/sales/html; not part of the app bundles or the token pipeline. |
| `packages/Sijilna/Brand/resources/views/admin/components/layouts/anonymous.blade.php` | view-color-literal x1 | Brand shell $brandColor fallback #0B3C5D when no brand colour is configured. |
| `packages/Sijilna/Ui/resources/assets/css/twenty-tokens.css` | stylesheet-color-literal x728 | Twenty theme token source copied verbatim from twenty-ui `generateThemeTokens.ts` (display-p3 values); it is the token definition file for rebuilt surfaces, not a consumer of tokens. The kit's own `sijilna-arabic.css` and `components.css` read `--t-*` and carry 0 literals. |
| `packages/Sijilna/Brand/resources/views/admin/components/layouts/index.blade.php` | view-color-literal x5 | Brand shell $brandColor fallback #0B3C5D plus the skip-link/focus #fff rules in the shell inline style block. |
| `packages/Sijilna/Brand/resources/views/admin/emails/layout.blade.php` | inline-style-color x2 | Brand transactional email inline hex colours (#5A6472, #202B3C) for mail-client compatibility. |
| `packages/Sijilna/Brand/resources/views/design/tokens.blade.php` | view-color-literal x1 | Prose on the token reference page quoting #12263A as an example of the channel mechanism. |
| `packages/Sijilna/Brand/resources/views/installer/installer/index.blade.php` | view-color-literal x2 | Installer flash message colours (#fde68a, #1F2937) in the Brand installer page. |
| `packages/Sijilna/Brand/resources/views/marketing/layout.blade.php` | view-color-literal x20 | Marketing landing page inline style block brand custom properties and static document colours. |
| `packages/Webkul/Admin/src/Resources/assets/css/app.css` | arbitrary-color-utility x3, unmapped-palette-utility x2, stylesheet-color-literal x19 | Core admin stylesheet not fully migrated: leftover stock Tailwind/hex literals (draggable-ghost #e0e7ff, @apply arbitrary hexes #eff6ff61/#3389ec, scrollbar and placeholder greys) and .label-active @apply of unmapped emerald-200/emerald-900 that body .label-active success tokens override in the rendered UI. |
| `packages/Webkul/Admin/src/Resources/views/activities/edit.blade.php` | arbitrary-color-utility x1 | Black rgba drop-shadow arbitrary utility (shadow-[0px_10px_20px_0px_#0000001F]); elevation migration is a component decision. |
| `packages/Webkul/Admin/src/Resources/views/activities/index.blade.php` | inline-style-color x2, view-color-literal x37 | FullCalendar event colours, the 12-colour activity picker palette, and calendar chrome rgba/box-shadow literals inside the page style block. |
| `packages/Webkul/Admin/src/Resources/views/components/activities/actions/activity/participants.blade.php` | arbitrary-color-utility x1 | Black rgba drop-shadow arbitrary utility (shadow-[0px_10px_20px_0px_#0000001F]); elevation migration is a component decision. |
| `packages/Webkul/Admin/src/Resources/views/components/datagrid/toolbar/mass-action.blade.php` | arbitrary-color-utility x2 | Two black rgba drop-shadow arbitrary utilities on the mass-action toolbar and menu. |
| `packages/Webkul/Admin/src/Resources/views/components/dropdown/index.blade.php` | arbitrary-color-utility x2 | Two black #0000001F drop-shadow arbitrary utilities on the dropdown panels. |
| `packages/Webkul/Admin/src/Resources/views/components/flash-group/item.blade.php` | arbitrary-color-utility x1, view-color-literal x13 | Legacy toast palette (#16A34A / #FF4D50 / #FBAD15 / #0E90D9) in inline colour strings plus a black shadow utility; recorded residual in palette-token-map.md. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/anonymous.blade.php` | view-color-literal x1 | $brandColor fallback #0E90D9 for the core anonymous layout when no brand colour is configured. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/header/desktop/mega-search.blade.php` | arbitrary-color-utility x1 | Multi-layer black rgba() drop-shadow arbitrary utility on the desktop mega-search panel. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/header/mobile/mega-search.blade.php` | arbitrary-color-utility x1 | Multi-layer black rgba() drop-shadow arbitrary utility on the mobile mega-search panel. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/header/notifications.blade.php` | inline-style-color x2 | #4CAF27 notification badge fill and icon colour set inline in the header notifications component. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/index.blade.php` | view-color-literal x5 | $brandColor fallback #0E90D9 plus the skip-link/focus #fff rules in the core shell inline style block. |
| `packages/Webkul/Admin/src/Resources/views/components/tags/index.blade.php` | arbitrary-color-utility x1, inline-style-color x1, view-color-literal x12 | Stored tag colour swatches (database hex palette and #546E7A default), inline tag chip colour string and a black shadow utility. |
| `packages/Webkul/Admin/src/Resources/views/configuration/field-type.blade.php` | view-color-literal x1 | Colour-picker field default #ffffff value in the configuration field component. |
| `packages/Webkul/Admin/src/Resources/views/configuration/index.blade.php` | arbitrary-color-utility x1 | Multi-layer black rgba() drop-shadow arbitrary utility on the configuration mega-search panel. |
| `packages/Webkul/Admin/src/Resources/views/dashboard/index/open-leads-by-states.blade.php` | view-color-literal x3 | Chart.js gradient rgba() stops and transparent border colour for the open-leads-by-state chart. |
| `packages/Webkul/Admin/src/Resources/views/dashboard/index/revenue-by-sources.blade.php` | view-color-literal x3 | Chart.js series colour palette for the revenue-by-sources chart. |
| `packages/Webkul/Admin/src/Resources/views/dashboard/index/revenue-by-types.blade.php` | view-color-literal x3 | Chart.js series colour palette for the revenue-by-types chart. |
| `packages/Webkul/Admin/src/Resources/views/dashboard/index/revenue.blade.php` | view-color-literal x2 | Chart.js rgba() bar colours for the revenue chart. |
| `packages/Webkul/Admin/src/Resources/views/dashboard/index/total-leads.blade.php` | arbitrary-color-utility x3, view-color-literal x3 | KPI dot arbitrary colour utilities (bg-[#8979FF], bg-[#63CFE5], bg-[#FFA8A1]) and the matching chart hex palette. |
| `packages/Webkul/Admin/src/Resources/views/dashboard/pdf.blade.php` | view-color-literal x11 | Dashboard PDF print template inline hex styles for mPDF static HTML. |
| `packages/Webkul/Admin/src/Resources/views/emails/layout.blade.php` | inline-style-color x1 | Transactional email inline hex colour for mail-client compatibility. |
| `packages/Webkul/Admin/src/Resources/views/emails/users/create.blade.php` | inline-style-color x2 | Transactional account email inline hex colours for mail-client compatibility. |
| `packages/Webkul/Admin/src/Resources/views/emails/users/forget-password.blade.php` | inline-style-color x6 | Transactional password-reset email inline hex colours and button fill for mail-client compatibility. |
| `packages/Webkul/Admin/src/Resources/views/errors/index.blade.php` | view-color-literal x1 | Error illustration SVG fill (#9CA3AF) baked into the inline vector. |
| `packages/Webkul/Admin/src/Resources/views/leads/index/kanban.blade.php` | view-color-literal x12 | Kanban avatar and tag colour palette arrays for the pipeline board. |
| `packages/Webkul/Admin/src/Resources/views/leads/view.blade.php` | view-color-literal x1 | Lead status colour map (#FEE2E2) for the record header badge. |
| `packages/Webkul/Admin/src/Resources/views/mail/index.blade.php` | view-color-literal x12 | Mail list tag and avatar colour palette arrays. |
| `packages/Webkul/Admin/src/Resources/views/mail/view.blade.php` | view-color-literal x12 | Mail thread tag and avatar colour palette arrays. |
| `packages/Webkul/Admin/src/Resources/views/quotes/pdf.blade.php` | view-color-literal x7 | Quote PDF print template inline hex styles for mPDF static HTML. |
| `packages/Webkul/Admin/src/Resources/views/settings/tags/index.blade.php` | view-color-literal x6 | Tag editor colour palette swatches. |
| `packages/Webkul/Admin/src/Resources/views/settings/web-forms/create.blade.php` | view-color-literal x6 | Web-form builder colour picker defaults (#F7F8F9, #FFFFFF, #263238, #0E90D9, #546E7A, #ffffff). |
| `packages/Webkul/Admin/src/Resources/views/settings/web-forms/edit.blade.php` | view-color-literal x1 | Web-form builder colour picker default value (#ffffff). |
| `packages/Webkul/Installer/src/Resources/assets/css/app.css` | arbitrary-color-utility x2, stylesheet-color-literal x11 | Installer package stylesheet with its own stock Tailwind config (no palette map). |
| `packages/Webkul/WebForm/src/Resources/assets/css/app.css` | arbitrary-color-utility x2, stylesheet-color-literal x10 | Web-form package stylesheet with its own stock Tailwind config (no palette map). |
| `packages/Webkul/WebForm/src/Resources/views/components/flash-group/item.blade.php` | arbitrary-color-utility x1, view-color-literal x13 | WebForm flash-group legacy toast palette and black shadow utility; the WebForm bundle has its own stock Tailwind config. |
