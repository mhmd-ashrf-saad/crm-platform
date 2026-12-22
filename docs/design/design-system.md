# Sijilna design system

Direction A, "Register": the colour palette, type, spacing, radius, elevation, density and size
tokens the admin is built from, and the rules for changing them. Updated 2026-12-20 (slice 8,
bead `crm-7qu.18`).

**Visual reference:** `/sijilna/design/tokens` (admin session required). The page renders every
token from the stylesheet in light and dark panels, reads each value back from `getComputedStyle()`,
so a missing token shows as a blank instead of failing quietly, and shows the per-client override
panel when one is configured. The stylesheet is served at `sijilna/assets/sijilna-tokens.css`
(route `sijilna.tokens`, long cache, `?v=<version>`).

| What | Where |
| --- | --- |
| Canonical token source (values, dark, density, tiers, rationale) | `packages/Sijilna/Brand/tokens/sijilna-tokens.json` |
| Hand-written component rules and RTL mirror (appended to the generated sheet) | `packages/Sijilna/Brand/tokens/components.css` |
| Generator (`make tokens` / `make tokens-check`) | `scripts/build-tokens.php` |
| Generated token stylesheet (`:root` light, `.dark`, component rules, RTL mirror) | `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css` |
| Generated reference-page token groups | `packages/Sijilna/Brand/resources/views/design/token-groups.php` |
| Generated Tailwind palette maps (Admin, WebForm, Installer), elevation plugin, `.box-shadow` class | `packages/Webkul/{Admin,WebForm,Installer}/tailwind.config.js` |
| Review page blade | `packages/Sijilna/Brand/resources/views/design/tokens.blade.php` → `/sijilna/design/tokens` |
| Direction A source tables (values, ratios, OKLCH derivation) | [rebrand-palette-directions.md](rebrand-palette-directions.md) §A, §10 |
| Family-by-family palette map, gap groups, dark and RTL audits | [palette-token-map.md](../../.agents/context/guides/palette-token-map.md) |
| Per-client palette override | [white-label-palette.md](../../.agents/context/guides/white-label-palette.md) |
| Brand identity, palette roles, measured ratios | [brand.md](../../.agents/context/operations/brand.md), [brand/palette.md](../../brand/palette.md) |
| Rebrand boundary and core-edit record | [rebrand-boundary.md](../../.agents/context/guides/rebrand-boundary.md) |
| Hardcoded-colour guard, baseline, per-file exception table | [design-token-guard.md](../../.agents/context/guides/design-token-guard.md) |
| Slice plan (slice 8 = this layer) | [design-clone-plan.md](design-clone-plan.md) |

## What a token is here

A token is a CSS custom property named `--sijilna-<group>-<step|role>` declared in the stylesheet
above — never a literal colour typed into a view. A surface asks for a role by name: through
`var(--sijilna-...)`, or through an existing Tailwind utility that the palette map points at the
token. Changing the token changes every surface that asks for it, in both colour modes.

The stylesheet is declared in IBM Carbon's three tiers, marked by block comments:

| Tier | What it holds | Naming | Examples |
| --- | --- | --- | --- |
| Global | raw scales and measures with no usage role: primary/neutral ramps, type scale, radii, spacing, motion, icon sizes/strokes, blur, z-index, line-height ratios | `--sijilna-<group>-<step>-<role>` | `--sijilna-primary-900-rgb`, `--sijilna-spacing-4`, `--sijilna-radius-md` |
| Alias | roles and states read by meaning: semantic triples, action, link, focus, surfaces, borders, text, table head/row states, header, elevation | `--sijilna-<role>` | `--sijilna-danger-text`, `--sijilna-surface-canvas`, `--sijilna-link` |
| Component | values only one component consumes: modal steps, table geometry, the tag palette, density modes, archetype geometry | `--sijilna-<component>-<part>` | `--sijilna-density-row-height`, `--sijilna-tag-bg-jade`, `--sijilna-kanban-card-bg` |

The `:root` block holds **378 tokens**: 181 are colour-bearing once `var()` chains resolve and 197
are measures (parity audit in [palette-token-map.md](../../.agents/context/guides/palette-token-map.md)).
Values for the gap groups come from the recorded references — Twenty CRM and Carbon — and every
collision with a Direction A value kept Direction A.

### Channels, not hex

Every colour a Tailwind utility resolves to is stored as **space-separated sRGB channels**
(`--sijilna-neutral-900-rgb: 18 38 58;`) and the map wraps it as
`rgb(var(--sijilna-neutral-900-rgb) / <alpha-value>)`. A variable holding a hex cannot carry an
opacity modifier — `bg-gray-900/50` would silently lose its alpha — so the channel form is what
keeps the first alpha modifier anyone writes working (a sweep of the views measured 0 in use today).
Hex values for the same tokens sit in comments beside the channel line and in the review page's
printed values. Tokens no utility resolves to (the 60 tag text/background pairs) keep hex pairs.

## Colour roles and contrast rules

| Role | Token | Light value | What may use it |
| --- | --- | --- | --- |
| Brand navy | `--sijilna-primary-900` (brand anchor) | `#0B3C5D` | Identity, header bar, action fill, link hover, table/invoice rules, logo ink |
| Brand green | `--sijilna-success-text` | `#1F6956` | Paid/settled state, success badge |
| Brand ochre | brand accent `#B07D2B` | `#B07D2B` | Accents, rules, **non-text marks only** — 3.38:1 on paper, never under a word |
| Paper | `--sijilna-surface-canvas` / `--sijilna-neutral-50` | `#FAF7F1` | Page canvas, reversed logo fill |
| Card | `--sijilna-surface-card` | `#FFFFFF` | Cards, grids, inputs |
| Sunken | `--sijilna-surface-sunken` | `#F1EDE6` | Sunk panels, toolbars, disabled fills |
| Ink | `--sijilna-text-primary` / `--sijilna-neutral-900` | `#12263A` | Body text |
| Secondary ink | `--sijilna-text-secondary` / `--sijilna-neutral-600` | `#5A6472` | Labels, metadata, column heads |
| Muted | `--sijilna-text-muted` / `--sijilna-neutral-500` | `#8E847F` | Icon glyphs and disabled text only — **never readable text** |
| Subtle border | `--sijilna-border-subtle` | `#E3DDD5` | Row rules inside a datagrid |
| Default border | `--sijilna-border-default` | `#D2CAC1` | Card and container borders |
| Strong border | `--sijilna-border-strong` | `#B3A9A2` | Hover borders and dividers that must be seen |
| Input border | `--sijilna-border-input` | `#8E847F` | Form control border; clears 3:1 non-text |
| Table head | `--sijilna-table-head-bg` | `#F1EDE6` | Datagrid header row |
| Row hover / selected | `--sijilna-row-hover` / `--sijilna-row-selected` | `#F1F7FD` / `#E0ECF5` | Datagrid row states |
| Header bar / text | `--sijilna-header-bar` / `--sijilna-header-text` | `#0B3C5D` / `#FAF7F1` | Admin header bar and reversed wordmark |
| Action | `--sijilna-action-bg` / `-hover` / `--sijilna-on-action` | `#0B3C5D` / `#1F4E71` / `#FAF7F1` | Primary button fill, hover, label |
| Danger fill | `--sijilna-action-danger-bg` / `--sijilna-on-danger` | `#99393B` / `#FFFFFF` | Destructive button fill and label |
| Link / focus | `--sijilna-link` / `-hover` / `--sijilna-focus-ring` | `#326084` / `#0B3C5D` / `#326084` | Links, inline actions, focus ring |
| Disabled | `--sijilna-disabled-bg` / `-text` / `-border` | `#E3DDD5` / `#8E847F` / `#D2CAC1` | Disabled controls (WCAG-exempt text) |

Semantic states keep one text, one background and one border each: Success `#1F6956` / `#EDF7F4` /
`#C1DBD2`; Warning `#85581B` / `#FCF5E9` / `#E8D1B3`; Danger `#99393B` / `#FDF1F1` / `#EDCCCA`;
Info `#3B5F7B` / `#EFF5FB` / `#C6D7E6`. Dark restates each pair in `.dark`; both modes and every
measured pair are tabulated in
[palette-token-map.md](../../.agents/context/guides/palette-token-map.md) and the review page.

**Contrast rules (the floor, not a suggestion):**

| Rule | Measured basis |
| --- | --- |
| Body text is ink `#12263A` or navy `#0B3C5D` on paper `#FAF7F1` / white only | 14.4:1 / 11.55:1 |
| Secondary text is `#5A6472` or darker | 5.61:1 on paper, 6.0:1 on card |
| **Ochre is never under text** — decoration, rules and non-text marks only | `#B07D2B` measures 3.38:1 on paper |
| Form control borders clear the 3:1 non-text floor | `--sijilna-border-input` `#8E847F` = 3.65:1 on white |
| The focus ring clears 3:1 | `#326084` = 6.68:1 on white |
| `text-muted` is not readable text | 3.65:1 on white; icons and disabled text only |
| Arabic body text holds a 16 px / weight 500 floor | A.5 Arabic column; the compact density cannot shrink it |
| Sanctioned pairs and ratios live in one place | [brand/palette.md](../../brand/palette.md); do not restate them elsewhere |

Known contrast costs accepted with the warm neutral ramp: `text-gray-400` falls 2.54:1 → 2.30:1 and
`text-gray-500` 4.83:1 → 3.65:1 on white (both tabulated in
[palette-token-map.md](../../.agents/context/guides/palette-token-map.md) "Known consequences").
Fixing them is a component/parity decision, not a mapping edit.

## Type roles

Nine roles, each with a Latin column and an Arabic column. Fonts: IBM Plex Sans (Latin), IBM Plex
Sans Arabic (Arabic), IBM Plex Mono (figures), all SIL OFL 1.1, self-hosted; the token layer names
the stacks and fetches nothing.

| Role | Latin (size / line-height — weight) | Arabic (size / line-height — weight) | Usage |
| --- | --- | --- | --- |
| Display | 28 / 36 — 600 | 30 / 44 — 600 | Login, empty states, page hero |
| H1 page title | 22 / 30 — 600 | 24 / 36 — 600 | Admin page header |
| H2 section | 18 / 26 — 600 | 20 / 32 — 600 | Section and card-group titles |
| H3 card title | 16 / 24 — 600 | 17 / 28 — 600 | Card and panel headers |
| Body | 14 / 22 — 400 | 16 / 28 — 500 | Grid cells, descriptions, form values |
| Body lead | 15 / 24 — 400 | 17 / 30 — 500 | Forms and detail pages |
| Small | 13 / 20 — 400 | 15 / 26 — 500 | Metadata under a value |
| Caption | 12 / 18 — 500, +0.02em | 14 / 24 — 500 | Column labels, chips, breadcrumbs |
| Numeric | 13 / 20 — 400, mono | — | IDs and amounts, tabular by construction |

| Type rule | Where it is enforced |
| --- | --- |
| Arabic is never smaller than its Latin companion in the same row | A.5 columns, `:lang(ar)` role tokens |
| Arabic body never below **16 px / weight 500**; only metadata and captions go below (15 px and 14 px, both weight 500, non-reading text) | brand floor, `.sijilna-type-*` Arabic column |
| Letter-spacing is forbidden in Arabic — tracking breaks joining | `--sijilna-text-caption-ar-tracking: normal`; `:lang(ar) .sijilna-type-numeric` forces `letter-spacing: normal` |
| Numerals are Western digits in tables, money and dates; phone numbers, addresses and dial codes stay LTR | recorded in [palette-token-map.md](../../.agents/context/guides/palette-token-map.md) §6 |
| Role classes are `.sijilna-type-{display,h1,h2,h3,body,body-lead,small,caption,numeric}`; `:lang(ar)` reads the `-ar` column | component rules block in the token stylesheet |
| Core markup reaches two roles without a view edit: `text-sm font-normal` maps to Body, `text-base font-semibold` maps to H3 | `.pair.pair` role maps (150 elements) |

## Spacing, radius, elevation, density and size models

| Model | Tokens | Values | Notes |
| --- | --- | --- | --- |
| Spacing | `--sijilna-spacing-multiplicator`, `--sijilna-spacing-0..26` | `4`; 0, 4, 8 … 104 px (step × 4 px) | 28 tokens; the global measure scale. Density and table padding keep their own Direction A values |
| Radius | `--sijilna-radius-{sm,md,lg,xl,pill}` | 3 / 6 / 8 / 10 / 999 px | sm checkbox, tag, small chip · md every control · lg card, panel, dropdown · xl drawer, modal, sheet · pill avatar, status badge. Component aliases (`--sijilna-control-radius`, `-button-radius`, `-panel-radius`, `-badge-radius`, `-tag-radius`, `-empty-state-radius`) point at these steps |
| Elevation | `--sijilna-elevation-1..3`, `-sidebar`, `-bottom-panel` | Three navy shadows at 4–10 % light, authored dark opacities; sidebar and bottom-panel tiers | `shadow-elevation-1..3` in the Tailwind map; `.box-shadow` (55 core card containers) = elevation-1; plain `shadow*` and the four arbitrary shadow utilities resolve to the tiers. Elevation is a hint; cards keep their 1px border |
| Motion | `--sijilna-animation-duration-{instant,fast,normal,slow}` | 75 / 150 / 300 / 1500 ms | Twenty durations; CSS carries ms |
| Blur | `--sijilna-blur-{light,medium,strong}` | `blur(6px)` / `blur(12px)` / `blur(20px)` | Radius only — no saturate/contrast chain |
| Icons | `--sijilna-icon-size-{sm,md,lg,xl}`, `--sijilna-icon-stroke-{sm,md,lg}` | 14 / 16 / 20 / 24 px; stroke 1.6 / 2 / 2.5 (unitless) | Stroke drops straight into SVG `stroke-width` |
| Z-index | `--sijilna-z-index-{hidden,footer,overlay,header,modal,dropdown,last-layer}` | −1, 5000, 6000, 8000, 9000, 9100, 2147483647 | Dropdown above modal so a menu inside a dialog is never cut off; last-layer is Twenty's guard |
| Modal | `--sijilna-modal-width-{sm,compact,md,lg,xl}`, `--sijilna-modal-height-xl` | 300 / 360 / 400 px / 53 % / 1200 px; 800 px | Component tier |
| Table geometry | `--sijilna-table-horizontal-cell-padding`, `-cell-margin`, `--sijilna-table-checkbox-column-width` | 8 / 8 / 32 px | Inner gutter and the checkbox column |
| Line-height ratios | `--sijilna-text-line-height-{lg,md}` | 1.5 / 1.1 | Generic prose and single-line labels; A.5 role line-heights win for role text |
| Tags | `--sijilna-tag-text-<name>`, `--sijilna-tag-bg-<name>` | 30 names × text/background = 60 tokens | Names map to Direction A roles (neutral, primary, success, warning, danger, info), light and dark hex pairs |

### Density

Comfortable is the default on `:root`; add `.sijilna-density-compact` or `.sijilna-density-tall` on a
subtree and the datagrid follows because the tokens are read at the element.

| Level | Row height | Cell padding (block / inline) | Control height | Latin size / line-height | Arabic size / line-height |
| --- | --- | --- | --- | --- | --- |
| comfortable | 52 px | 14 / 16 px | 38 px | 14 / 22 | 16 / 28 |
| compact | 38 px | 7 / 12 px | 32 px | 13 / 20 | 16 / 28 |
| tall | 64 px | 20 / 20 px | 48 px | 15 / 24 | 17 / 30 |

Compact pays in padding, never in Arabic type: Arabic stays 16 / 28.

## How the palette map reaches the untouched core views

No core view was rewritten for the palette, the components or the RTL pass. The 207 core admin
views keep their Tailwind class names (`gray-800` still says `gray-800`) and resolve tokens through
these mechanisms:

| Mechanism | What it does |
| --- | --- |
| Palette map in `packages/Webkul/{Admin,WebForm,Installer}/tailwind.config.js` | `theme.extend.colors` redefines the families the views name so each utility reads a token's channel variable through `rgb(var(--sijilna-…-rgb) / <alpha-value>)`. Neutral families `gray`, `slate`, `neutral` → the same step of the neutral ramp; brand families `blue`, `sky`, `cyan` → the same step of the primary ramp; semantic families collapse by role — shades 50–200 → the state's background, 300–400 → its border, 500–950 → its text — so `bg-green-200 text-green-900` and its `dark:` pair keep their relationship in both modes. `rose` maps to danger; `pink`, `purple`, `violet`, `lime` to info. The palette map is generated into all three configs from the token source; the family table, deviations and measured counts are in [palette-token-map.md](../../.agents/context/guides/palette-token-map.md) |
| Token stylesheet linked before the Vite bundle | The brand provider serves `sijilna-tokens.css` in the layout `<head>` ahead of the bundle, so its component rules win on **specificity** rather than source order (`body .table-responsive .row` = 0,2,1 against `py-4`'s 0,1,0; dark rules carry `html.dark` to outrank Tailwind's `:is(.dark *)` at 0,3,0). No `!important` except two facing an existing `!important` |
| Attribute-token selectors | `[class~="…"]` matches one whitespace-separated class token whole, so a component rule reaches a core element written as `h-[74px]` or `lg:sticky` without depending on class order or escaping arbitrary-value syntax |
| Role maps | The paired utilities that *are* A.5 roles — `text-sm font-normal` (body) and `text-base font-semibold` (H3) — are resolved as roles in the stylesheet, reaching 150 core elements with no view edit |
| Tailwind extensions | `theme.extend.boxShadow` maps `shadow-elevation-1..3` onto the elevation tokens (an arbitrary `shadow-[var(…)]` is parsed as a shadow colour and emits no shadow); the plugin defines `.box-shadow`, which 55 core card containers already named but `app.css` never defined |

Measured coverage: **70 distinct family-shade pairs across 3,632 occurrences in 211 files**, 69
mapped, 1 justified exception — `gray-80`, a typo in three core views (`dark:hover:bg-gray-80`) that
Tailwind has never generated a rule for and that stays dead until a component bead touches them.
The seven zero-occurrence families (`amber`, `emerald`, `teal`, `indigo`, `fuchsia`, `stone`,
`zinc`) are deliberately unmapped; the guard refuses a new occurrence.

## Dark mode and RTL

Both are audited in
[palette-token-map.md](../../.agents/context/guides/palette-token-map.md), not repeated here.

| Concern | Mechanism | Where it is checked |
| --- | --- | --- |
| Dark colour tokens | `darkMode: 'class'` (`html.dark`). Every colour-bearing token whose meaning changes in dark is restated in `.dark` — 158 of 181 restated, 23 mode-neutral (the 22 ramp channel steps and `--sijilna-action-danger-bg`), 0 missing. Component aliases are restated too, because an alias on `:root` resolves its `var()` at `:root` and would keep the light value in a dark subtree | Parity audit in [palette-token-map.md](../../.agents/context/guides/palette-token-map.md); review page renders a `.dark` panel beside the light one; [AnonymousDarkModeTest.php](../../tests/Feature/AnonymousDarkModeTest.php) |
| Dark gaps in core markup | A core view naming a light-only value gets an `html.dark` rule in the token stylesheet or a Brand view override, never a view edit | Accepted residuals listed in [palette-token-map.md](../../.agents/context/guides/palette-token-map.md) §"Accepted dark-mode residuals" |
| RTL properties | Views use Tailwind's logical utilities only (`ps`/`pe`, `ms`/`me`, `start`/`end`, `text-start`/`text-end`, `border-s`/`border-e`, `rounded-s`/`rounded-e`, `float-start`/`float-end`); the token stylesheet declares logical properties only and carries no RTL mirror block. The small physical allowlist (centred `left-1/2` with `-translate-x-1/2`, transform endpoints, the drawer's deliberate physical right pin) is documented in the guard | [RtlMirrorStylesheetTest.php](../../tests/Feature/RtlMirrorStylesheetTest.php) (4 cases: no physical direction declaration in either stylesheet; no physical direction utility in any Blade/Vue/JS template outside the allowlist; the RTL mirror block gone from components/token CSS; the built admin stylesheet serves `.dark[dir=rtl] .stage:before`, `[dir=rtl] .custom-select` and the logical utilities with no mirror rule) |
| RTL glyphs | Purely directional glyphs are paired in the views with `rtl:` variants (pagination and filter arrows; the tree toggle toggles `rtl:icon-left-arrow` with `icon-right-arrow`); the Brand installer override keeps its inline rule. No global glyph-reflection rule remains; logos, the clock, media controls and charts are not mirrored (Carbon) | same guard and §6 of [palette-token-map.md](../../.agents/context/guides/palette-token-map.md) |

## Adding a token

1. **Edit the source.** Add the token to the matching section in
   `packages/Sijilna/Brand/tokens/sijilna-tokens.json` with its `name`, light
   `value`, `note` (the rationale or hex), tier/group metadata and section
   `comment` explaining where the value came from. Keep one entry per token.
2. **Channels and the map, if a utility resolves to it.** Store colour as
   `--sijilna-<name>-rgb: r g b;` and, if it needs a new palette family, add it to
   `palette.families` in the same JSON; the generator emits the family/shade map
   into Admin, WebForm and Installer `tailwind.config.js` at
   `rgb(var(--sijilna-<name>-rgb) / <alpha-value>)`. Measures need no `-rgb` twin.
3. **Dark restatement.** If the token is colour-bearing and its meaning changes in
   dark, add its `dark` value to the token entry and reference its name in
   `dark.groups`. Leave a mode-neutral token (a ramp step the views step per mode)
   out of `.dark` on purpose. Density overrides go in `compact`/`tall` on the token
   entry.
4. **Run the generator.** `make tokens` rewrites the token stylesheet, the
   reference-page groups, the three Tailwind maps and the map table in this guide.
   `make tokens-check` must be clean in CI.
5. **Review page.** The generated `token-groups.php` is read by
   `packages/Sijilna/Brand/resources/views/design/tokens.blade.php`, so the page
   prints the new token in both panels from the stylesheet without a manual row —
   values are read back from the page, never typed.
6. **Rebuild only when the Tailwind map changed.** `make assets` rebuilds all five
   bundles from the lockfiles; bundles are gitignored (P5), never committed. A
   token-only edit to the JSON needs no Vite build (the stylesheet is served as its
   own asset).
7. **Verify.** `make tokens` twice produces no diff, `make tokens-check`,
   `./vendor/bin/pint --test`, then `make test` — which includes the colour guard
   ([DesignTokenGuardTest.php](../../tests/Feature/DesignTokenGuardTest.php)), the
   palette tests ([WhiteLabelPaletteTest.php](../../tests/Feature/WhiteLabelPaletteTest.php))
   and the RTL guard.

A colour literal belongs in the token JSON source only: the generated
`sijilna-tokens.css` is the only stylesheet the guard allows literals in, and it
refuses them everywhere else. The other generated token sheet,
`twenty-tokens.css`, is recognised as generated upstream, so it carries no
hand-written exception reason.

## Per-client palette override

A client instance is re-branded by configuration — no code edit, no client branch in a view. Set
`SIJILNA_BRAND_PRIMARY_COLOR` in that instance's `.env`; `PrimaryScale` derives primary 50–950 in
OKLCH from the anchor (pinned at `primary-900`, Direction A lightness ladder and chroma profile at
the anchor's hue, gamut-mapped into sRGB by chroma reduction) and `BrandingServiceProvider` appends
the override block after the token stylesheet on the `sijilna.tokens` route, per request with no
build step. A contrast gate refuses the whole derivation and keeps the house palette (logging a
warning) when the anchor is below 4.5:1 on paper, when a derived light/dark text, link, chip, row,
tag, action or header pair is below 4.5:1, or when the dark secondary border is below 3:1.

| Overridable | Pinned |
| --- | --- |
| Primary ramp 50–950; action, action hover, secondary action text/border, link, link hover, focus ring, row hover, row selected, header bar/border; cyan, turquoise, sky and blue tag pairs in light and dark | Neutral ramps, semantic success/warning/danger/info colours, radii, typography, density, elevation, spacing, motion, logo assets |

The review page shows a "Per-client palette override" panel with the anchor and derived steps when a
palette is valid, and no panel when unconfigured or refused. Derivation and refusal cases:
[white-label-palette.md](../../.agents/context/guides/white-label-palette.md).

## Guard, exceptions and residuals

`tests/Feature/DesignTokenGuardTest.php` fails when a **new** hardcoded colour appears outside the
token layer. It runs a pure-PHP scanner (`tests/Support/design-token-guard.php`) over the four view
roots (`packages/Webkul/Admin/src/Resources/views`, `packages/Sijilna/Brand/resources/views`,
`packages/Webkul/WebForm/src/Resources/views`, `packages/Sijilna/Ui/resources/views` and
`packages/Sijilna/Ui/resources/js`, blade/php/vue/js files) and every committed stylesheet except
the generated token sheets and generated bundles, and compares the counts with a ceiling baseline
at `tests/Fixtures/design-token-baseline.json`. Deletions are always allowed; growth fails.
Regenerate with `php scripts/design-token-guard.php --write-baseline`.

| Pattern | Catches | Baseline (files / occurrences) |
| --- | --- | --- |
| `arbitrary-color-utility` | any colour utility with a literal in brackets — `text-[#123456]`, `bg-[#…]`, `border-[rgb(…)]`, `fill-[…]`, `ring-[…]`, `shadow-[… rgba(…)]`, including `@apply` inside a stylesheet | 8 files / 14 |
| `unmapped-palette-utility` | stock Tailwind palette families the map does not define (`amber`, `emerald`, `teal`, `indigo`, `fuchsia`, `stone`, `zinc`), in views and `@apply`; mapped families are read from `tailwind.config.js` | 1 file / 2 (`.label-active`'s `emerald-200`/`emerald-900` in core `app.css`) |
| `inline-style-color` | hex or non-token `rgb()`/`hsl()`/`oklch()` inside a `style="…"` or `:style="…"` attribute, excluding `rgb(var(--…))` token channels | 8 files / 17 |
| `view-color-literal` | any remaining hex/rgb/hsl/oklch literal in a view — PHP strings, `<style>` blocks, chart/JS colour arrays, SVG fills (comments are stripped first) | 17 files / 100 |
| `stylesheet-color-literal` | any hex or non-token `rgb()` literal in a committed stylesheet outside the generated token sheets | 5 files / 64 |

**When the guard fires:** replace the literal with a token (or a mapped utility / `var(--sijilna-…)`
reference); or, if it genuinely cannot move, add a justified exception by recording a reason in the
baseline's `reasons` map and a row in the exception table in
[design-token-guard.md](../../.agents/context/guides/design-token-guard.md), then run
`php scripts/design-token-guard.php --write-baseline` and commit both files with the change. The
full per-file exception table and reaction steps live in that guide; the baseline file carries one
reason per file.

**Known exceptions and residuals:**

| Item | State |
| --- | --- |
| Core `app.css` leftovers: stock hex/arbitrary `@apply` values, scrollbar/placeholder greys, `.label-active`'s unmapped `emerald-200`/`emerald-900` (overridden in the rendered UI by `body .label-active` success tokens) | Baselined, 1 of 5 stylesheet files; a core-edit follow-up, recorded in [rebrand-boundary.md](../../.agents/context/guides/rebrand-boundary.md) |
| WebForm and Installer `tailwind.config.js` palette maps are generated from the same token source as Admin since `crm-e2sj.4`; their package stylesheets still carry legacy colour literals (`arbitrary-color-utility` x2 each) and are baselined | Palette map closed (`crm-hq70`); CSS literals remain baselined |
| Stored-colour data: tag rows store a hex per tag, the web-form builder stores surface/title/label/submit colours per form, kanban and mail read stored tag colours; saturated stored hexes sit at 2.0–3.2:1 in both modes | Stored-colour mapping gap, documented in [palette-token-map.md](../../.agents/context/guides/palette-token-map.md) dark audit |
| Transactional email templates (Admin and Brand) and the dashboard/quote PDF templates use inline hex for mail-client and mPDF compatibility | Baselined (`inline-style-color` / `view-color-literal`) |
| `gray-80` typo in three core views (`dark:hover:bg-gray-80`) never generated a rule | Stays unmapped until a component bead touches those views |
| Flash-group info toast `#0E90D9` and the legacy flash palette; the tags component's six stored swatch dots | Accepted residuals, recorded in [palette-token-map.md](../../.agents/context/guides/palette-token-map.md) and [rebrand-boundary.md](../../.agents/context/guides/rebrand-boundary.md) |
| `text-gray-400` / `text-gray-500` contrast costs from the warm ramp; `text-muted` below 4.5:1; dark primary-family text utilities without a `dark:` step (~3.2:1 on a dark card); disabled placeholder 3.1:1 (WCAG-exempt) | Measured and accepted, not token gaps |
| Guard scope limits: JS asset files under `Resources/assets/js/**`, built bundles under `public/*/build/**`, PHP classes under `app/` and `packages/*/src`, CSS named colours (`color: red`) and colours stored in the database or config are not scanned | Documented in [design-token-guard.md](../../.agents/context/guides/design-token-guard.md) |
