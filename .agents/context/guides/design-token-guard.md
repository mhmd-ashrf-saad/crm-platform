<!-- Context: guides/design-token-guard.md | Priority: high | Version: 1.1 | Updated: 2026-12-22 -->

# Design-token guard

A new hardcoded colour outside the generated token stylesheets fails the test suite. The guard is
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
- **Mapped palette families come from the generated palette map in `packages/Webkul/Admin/tailwind.config.js`.**
  Mapping a family (source: `packages/Sijilna/Brand/tokens/sijilna-tokens.json`) is what lets its
  utilities through; the seven stock families the map leaves out are `amber`, `emerald`, `teal`,
  `indigo`, `fuchsia`, `stone`, `zinc`.
- **Generated token sheets are the only stylesheets allowed colour literals.** A committed stylesheet
  is skipped only when it is listed in `DESIGN_TOKEN_GUARD_GENERATED_STYLESHEETS` and carries its
  generated marker (`sijilna-tokens.css` from `make tokens`, `twenty-tokens.css` from upstream
  `generateThemeTokens.ts`). Every hand-written stylesheet, including
  `packages/Sijilna/Brand/tokens/components.css`, is scanned, so its zero literals are enforced
  rather than excused.

## What the guard scans

| Pattern | Scope | Catches | Baseline (files / occurrences) |
| --- | --- | --- | --- |
| `arbitrary-color-utility` | view roots + committed stylesheets | any colour utility with a literal in brackets: `text-[#123456]`, `bg-[#...]`, `border-[rgb(...)]`, `fill-[...]`, `ring-[...]`, `shadow-[... rgba(...)]`, `@apply bg-[#...]` | 8 / 14 |
| `unmapped-palette-utility` | view roots + committed stylesheets | stock Tailwind palette families the map does not define (`amber`, `emerald`, `teal`, `indigo`, `fuchsia`, `stone`, `zinc`), any shade, variant or opacity | 1 / 2 |
| `inline-style-color` | view roots | hex or non-token `rgb()`/`hsl()`/`oklch()` inside a `style="..."` or `:style="..."` attribute; `rgb(var(--...))` token channels are not flagged | 8 / 17 |
| `view-color-literal` | view roots | any remaining colour literal in a view: PHP/JS strings, `<style>` blocks, chart arrays, SVG attributes | 17 / 100 |
| `stylesheet-color-literal` | committed stylesheets | any hex (3-8 digits) or non-token `rgb()` literal in a stylesheet outside the generated token sheets | 5 / 64 |

Scanned scope: `packages/Webkul/Admin/src/Resources/views`, `packages/Sijilna/Brand/resources/views`,
`packages/Webkul/WebForm/src/Resources/views`, `packages/Sijilna/Ui/resources/views` and
`packages/Sijilna/Ui/resources/js` (`.blade.php`, `.php`, `.vue`, `.js` — 420 files at landing), plus
every committed `*.css` from `git ls-files` except the two generated token sheets
(`sijilna-tokens.css`, `twenty-tokens.css`) and generated bundles under `public/*/build/`
(14 stylesheets at landing).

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

## Current baseline: 30 files, 197 occurrences (documented below)

The 197 occurrences are 14 arbitrary utilities + 2 unmapped-palette utilities + 17 inline-style colours + 100 view-colour literals + 64 stylesheet literals.
The two generated token sheets (`sijilna-tokens.css` from `make tokens`, `twenty-tokens.css` from upstream) are excluded by marker and carry no baseline reason; the hand-written `packages/Sijilna/Brand/tokens/components.css` is scanned and carries 0 literals.

| File | Counts by pattern | Why it stays |
| --- | --- | --- |
| `docs/sales/html/print.css` | stylesheet-color-literal x15 | Static sales-document print stylesheet under docs/sales/html; not part of the app bundles or the token pipeline. |
| `packages/Sijilna/Brand/resources/views/admin/components/layouts/anonymous.blade.php` | view-color-literal x1 | Brand shell $brandColor fallback #0B3C5D when no brand colour is configured. |
| `packages/Sijilna/Brand/resources/views/admin/components/layouts/index.blade.php` | view-color-literal x5 | Brand shell $brandColor fallback #0B3C5D plus the skip-link/focus #fff rules in the shell inline style block. |
| `packages/Sijilna/Brand/resources/views/admin/emails/layout.blade.php` | inline-style-color x2 | Brand transactional email inline hex colours (#5A6472, #202B3C) for mail-client compatibility. |
| `packages/Sijilna/Brand/resources/views/installer/installer/index.blade.php` | view-color-literal x2 | Installer flash message colours (#fde68a, #1F2937) in the Brand installer page. |
| `packages/Sijilna/Ui/resources/assets/css/marketing.css` | stylesheet-color-literal x9 | Marketing site keeps the declared brand palette (paper/ink/blue/green/ochre/secondary/line/danger/white) as custom properties per blueprint E.3 and G.4: the public site is the brand palette, the admin is Twenty tokens plus the client accent. Eight values are the brand constants, not design-system colours. |
| `packages/Sijilna/Ui/resources/js/components/ActivityCalendar.vue` | inline-style-color x2, view-color-literal x7 | Calendar event palette (7 hex strings) and the inline --si-event-bg custom property that carries each event color; intentional carry-over of the retired legacy activities calendar palette until a token palette is chosen. |
| `packages/Sijilna/Ui/resources/js/components/MailRow.vue` | view-color-literal x1 | Stored per-tag color from the email tag record (user-managed tag colours), applied inline as the legacy mail list did. |
| `packages/Sijilna/Ui/resources/js/components/RecordBoardCard.vue` | inline-style-color x1, view-color-literal x12 | Stored tag colour swatches (database hex palette) mapped to readable chip text and inline tag background; same stored-tag exception class as tags/index.blade.php. |
| `packages/Sijilna/Ui/resources/js/islands/LeadTagsIsland.vue` | view-color-literal x9 | Stored tag colour swatches (database hex palette plus dark/light contrast ink) for the create/attach tag chips; same stored-tag exception class as tags/index.blade.php. |
| `packages/Webkul/Admin/src/Resources/assets/css/app.css` | arbitrary-color-utility x3, stylesheet-color-literal x19, unmapped-palette-utility x2 | Core admin stylesheet not fully migrated: leftover stock Tailwind/hex literals (draggable-ghost #e0e7ff, @apply arbitrary hexes #eff6ff61/#3389ec, scrollbar and placeholder greys) and .label-active @apply of unmapped emerald-200/emerald-900 that body .label-active success tokens override in the rendered UI. |
| `packages/Webkul/Admin/src/Resources/views/components/activities/actions/activity/participants.blade.php` | arbitrary-color-utility x1 | Black rgba drop-shadow arbitrary utility (shadow-[0px_10px_20px_0px_#0000001F]); elevation migration is a component decision. |
| `packages/Webkul/Admin/src/Resources/views/components/datagrid/toolbar/mass-action.blade.php` | arbitrary-color-utility x2 | Two black rgba drop-shadow arbitrary utilities on the mass-action toolbar and menu. |
| `packages/Webkul/Admin/src/Resources/views/components/dropdown/index.blade.php` | arbitrary-color-utility x2 | Two black #0000001F drop-shadow arbitrary utilities on the dropdown panels. |
| `packages/Webkul/Admin/src/Resources/views/components/flash-group/item.blade.php` | arbitrary-color-utility x1, view-color-literal x13 | Legacy toast palette (#16A34A / #FF4D50 / #FBAD15 / #0E90D9) in inline colour strings plus a black shadow utility; recorded residual in palette-token-map.md. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/anonymous.blade.php` | view-color-literal x1 | $brandColor fallback #0E90D9 for the core anonymous layout when no brand colour is configured. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/header/notifications.blade.php` | inline-style-color x2 | #4CAF27 notification badge fill and icon colour set inline in the header notifications component. |
| `packages/Webkul/Admin/src/Resources/views/components/layouts/index.blade.php` | view-color-literal x5 | $brandColor fallback #0E90D9 plus the skip-link/focus #fff rules in the core shell inline style block. |
| `packages/Webkul/Admin/src/Resources/views/components/tags/index.blade.php` | arbitrary-color-utility x1, inline-style-color x1, view-color-literal x12 | Stored tag colour swatches (database hex palette and #546E7A default), inline tag chip colour string and a black shadow utility. |
| `packages/Webkul/Admin/src/Resources/views/configuration/field-type.blade.php` | view-color-literal x1 | Colour-picker field default #ffffff value in the configuration field component. |
| `packages/Webkul/Admin/src/Resources/views/dashboard/pdf.blade.php` | view-color-literal x11 | Dashboard PDF print template inline hex styles for mPDF static HTML. |
| `packages/Webkul/Admin/src/Resources/views/emails/layout.blade.php` | inline-style-color x1 | Transactional email inline hex colour for mail-client compatibility. |
| `packages/Webkul/Admin/src/Resources/views/emails/users/create.blade.php` | inline-style-color x2 | Transactional account email inline hex colours for mail-client compatibility. |
| `packages/Webkul/Admin/src/Resources/views/emails/users/forget-password.blade.php` | inline-style-color x6 | Transactional password-reset email inline hex colours and button fill for mail-client compatibility. |
| `packages/Webkul/Admin/src/Resources/views/quotes/pdf.blade.php` | view-color-literal x7 | Quote PDF print template inline hex styles for mPDF static HTML. |
| `packages/Webkul/Admin/src/Resources/views/settings/tags/index.blade.php` | view-color-literal x6 | Tag editor colour palette swatches. |
| `packages/Webkul/Admin/src/Resources/views/settings/web-forms/create.blade.php` | view-color-literal x6 | Web-form builder colour picker defaults (#F7F8F9, #FFFFFF, #263238, #0E90D9, #546E7A, #ffffff). |
| `packages/Webkul/Admin/src/Resources/views/settings/web-forms/edit.blade.php` | view-color-literal x1 | Web-form builder colour picker default value (#ffffff). |
| `packages/Webkul/Installer/src/Resources/assets/css/app.css` | arbitrary-color-utility x2, stylesheet-color-literal x11 | Installer package stylesheet still carries legacy literal colours; its Tailwind palette map is now generated from the token source (crm-e2sj.4/crm-hq70), so these are pending CSS migration. |
| `packages/Webkul/WebForm/src/Resources/assets/css/app.css` | arbitrary-color-utility x2, stylesheet-color-literal x10 | Web-form package stylesheet still carries legacy literal colours; its Tailwind palette map is now generated from the token source (crm-e2sj.4/crm-hq70), so these are pending CSS migration. |
