<!-- Context: guides/palette-token-map.md | Priority: high | Version: 1.1 | Updated: 2026-12-20 -->

# Palette token map

Every literal Tailwind palette utility in the admin views and the design token it
now resolves to. Direction A, "Register" (bead `crm-7qu.3`). Nothing in
`packages/Webkul/Admin/src/Resources/views` was rewritten: the class names still
say `gray-800`, and `packages/Webkul/Admin/tailwind.config.js` points the family
at the CSS variables in
`packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css`.

## Key points

- **70 distinct family-shade pairs across 3,632 occurrences in 211 files** were
  found by the sweep below. 69 are mapped, 1 (`gray-80`) is a justified
  exception, and the arithmetic closes exactly.
- **The scales are channels, not hex.** Each variable holds
  `18 38 58`-style sRGB channels because the map wraps them as
  `rgb(var(--sijilna-neutral-900-rgb) / <alpha-value>)`. A hex variable cannot
  carry an opacity modifier, so `bg-gray-900/50` would lose its alpha. Measured:
  zero palette utilities in the views use an alpha modifier today; the mechanism
  exists so the first one written later cannot break silently.
- **Three rules, in order of precedence.** Neutral family → the same step of the
  neutral scale. Brand family → the same step of the primary scale. Semantic
  family → the matching role (background / border / text), not the same step.
- **Re-run the sweep after an upstream merge** (commands at the end). A family or
  shade that appears and is not in this table is an unmapped literal colour.

## The rules

1. **Neutral, shade for shade.** `gray`, `slate` and `neutral` all map to
   `--sijilna-neutral-<same step>`. The neutral scale was derived from the brand
   cream `#FAF7F1` at the same OKLCH lightness targets as Tailwind's grey ramp, so
   step N keeps step N's role: light steps are surfaces, dark steps are text and
   borders. `slate` joins `gray` rather than keeping its own cool cast because a
   second neutral ramp would put two greys on one screen.
2. **Brand, shade for shade.** `blue`, `sky` and `cyan` map to
   `--sijilna-primary-<same step>`. All three are used as small accents (link
   text, the active-filter dot, an icon glyph, an activity chip), never as a
   state, so they belong on the brand ramp and not on `info`.
3. **Semantic, by role.** The direction defines one text, one background and one
   border per state, not eleven steps, so a whole family collapses onto three
   values by shade:

   | Shades | Role | Token |
   | ------ | ---- | ----- |
   | 50, 100, 200 | background | `--sijilna-<state>-bg` |
   | 300, 400 | border | `--sijilna-<state>-border` |
   | 500, 600, 700, 800, 900, 950 | text | `--sijilna-<state>-text` |

   The collapse is safe because it never crosses a role: a light shade stays a
   background and a dark shade stays ink in both colour modes, so
   `bg-green-200 text-green-900` keeps its relationship to its `dark:` pair, and
   the `dark:` branch of the token flips both together.

## The map

| Family | Shades used (occurrences) | Target |
| ------ | ------------------------- | ------ |
| `gray` | 50(36) 100(138) 200(101) 300(727) 400(495) 500(58) 600(325) 700(20) 800(772) 900(364) 950(140) | `neutral-<step>` |
| `slate` | 100(3) 200(5) 300(17) 600(14) 800(1) 900(12) 950(1) | `neutral-<step>` |
| `neutral` | 100(3) | `neutral-<step>` |
| `blue` | 50(1) 100(7) 200(7) 300(3) 400(1) 600(18) 800(9) 900(1) | `primary-<step>` |
| `sky` | 100(4) 600(11) | `primary-<step>` |
| `cyan` | 200(2) 400(1) 800(2) 900(2) | `primary-<step>` |
| `green` | 50(5) 100(10) 200(35) 400(1) 500(42) 600(44) 700(4) 800(1) 900(7) | `success-<role>` |
| `red` | 50(1) 100(10) 200(16) 500(53) 600(60) 800(1) 900(1) | `danger-<role>` |
| `rose` | 100(3) 600(2) | `danger-<role>` |
| `orange` | 50(1) 100(1) 200(5) 400(1) 600(2) 800(5) 900(1) | `warning-<role>` |
| `yellow` | 200(2) 400(1) 900(4) | `warning-<role>` |
| `pink` | 200(1) 400(1) 900(1) | `info-<role>` |
| `purple` | 100(1) 800(1) | `info-<role>` |
| `violet` | 50(2) | `info-<role>` |
| `lime` | 200(1) 900(1) | `info-<role>` |

Occurrence prefixes included in the sweep: `bg`, `text`, `border`, `ring`,
`from`, `to`, `via`, `divide`, `placeholder`, `fill`, `stroke`. `stroke-` and
`fill-` contribute nothing today - every `stroke-*` in the views is
`stroke-linecap`, `stroke-linejoin`, `stroke-width` or `stroke-dash*`, which are
not colours.

## Exceptions

| Class | Occurrences | Why it is not mapped |
| ----- | ----------- | -------------------- |
| `gray-80` | 3 | A typo in three core views (`dark:hover:bg-gray-80` in the datagrid row actions and the activities toolbar). Tailwind has no step 80, so the class has never generated a rule and those hovers have never had a dark-mode background. Adding an `80` step would change the rendered UI by creating a rule that never existed, which is a behaviour change dressed as a token map. It stays unmapped; the dead class stays dead until bead `crm-7qu.5` touches those components. |

Families with **zero** occurrences, deliberately not mapped, so the table above
stays a record of what exists rather than a guess at what might:
`amber`, `emerald`, `teal`, `indigo`, `fuchsia`, `stone`, `zinc`. If an upstream
merge introduces one, add it here and map it by the rules above.

## The arithmetic

- 70 distinct family-shade pairs found.
- 69 mapped (the table above).
- 1 justified exception (`gray-80`).
- **69 + 1 = 70.** Nothing in the admin views is left unclassified.

## Deviations from the brief, with the evidence

- **`rose` maps to danger, not to info.** The brief's section 3 groups
  `rose, pink, purple, violet, lime` under `info`. All five `rose` occurrences are
  negative-state marks - `icon-rotten` on the lead kanban and in mail, and a
  "rotten" tag - so mapping them to an informational tint would turn a failure
  state into a neutral one. `pink`, `purple`, `violet` and `lime` stay on `info`:
  they are the avatar identity palette, a help-card tint and an example component,
  none of which carries a state.
- **`--sijilna-danger-bg` was defined twice in the brief** (A.3 `#FDF1F1` the
  semantic surface, A.4 `#99393B` the danger button fill). Both values ship: the
  surface keeps the A.3 name and the button fill is `--sijilna-action-danger-bg`.
- **`sky` and `cyan` stay on the primary scale** instead of moving to `info` as
  section 3 suggests, because the primary ramp has a step for every shade they
  use while `info` has three, and neither family is used as a state.

## Known consequences, measured (for bead crm-7qu.5 and crm-7qu.6)

These are the honest costs of mapping a cool grey ramp onto a warm cream one, and
they are recorded here so the parity audit starts from numbers instead of a
surprise.

| Class | Before (Tailwind) | After (token) | Contrast on white |
| ----- | ----------------- | ------------- | ----------------- |
| `text-gray-400` (495 uses) | `#9CA3AF` | `#B3A9A2` | 2.54:1 → 2.30:1 |
| `text-gray-500` (58 uses) | `#6B7280` | `#8E847F` | 4.83:1 → 3.65:1 |
| `text-gray-600` (325 uses) | `#4B5563` | `#5A6472` | 7.56:1 → 6.00:1 |
| `border-gray-300` (727 uses) | `#D1D5DB` | `#D2CAC1` | non-text, 1.47:1 → 1.62:1 |

`gray-400` and `gray-500` lose contrast. That is the brief's ramp, not a mistake
in the map: the neutral scale's chroma is warm, so equal lightness reads lighter.
Fixing it means choosing different steps for those roles, which is a component
decision (bead `crm-7qu.5`) and a measured parity decision (bead `crm-7qu.6`), not
a mapping decision.

## Re-running the sweep

```bash
V=packages/Webkul/Admin/src/Resources/views
# total occurrences and distinct family-shade pairs
grep -rhoE '\b(bg|text|border|ring|from|to|via|divide|placeholder|fill|stroke)-(gray|blue|red|green|amber|orange|yellow|indigo|purple|pink|teal|cyan|emerald|lime|rose|violet|fuchsia|sky|slate|zinc|neutral|stone)-[0-9]{2,3}\b' $V | wc -l
grep -rhoE '\b(bg|text|border|ring|from|to|via|divide|placeholder|fill|stroke)-(gray|blue|red|green|amber|orange|yellow|indigo|purple|pink|teal|cyan|emerald|lime|rose|violet|fuchsia|sky|slate|zinc|neutral|stone)-[0-9]{2,3}\b' $V | sed -E 's/^(bg|text|border|ring|from|to|via|divide|placeholder|fill|stroke)-//' | sort -u | wc -l
# opacity modifiers on a palette utility (must stay 0 until one is added on purpose)
grep -rEo '(bg|text|border|ring|from|to|via|divide)-(gray|blue|red|green|amber)-[0-9]{2,3}/[0-9]{1,3}' $V | wc -l
```

## Upstream 2.2 merge rule

`packages/Webkul/Admin/tailwind.config.js` is a merge point on every Krayin
release. Keep the variable mapping on top of upstream's new defaults; when
upstream adds a palette family or a step, map it too - add the variable to the
token stylesheet and the row here - rather than leaving a literal Tailwind colour
in the build.

## Gap groups filled on crm-7qu.12

Direction A is silent for these groups; the recorded references fill them under
the one rule - where a reference collides with a Direction A value, Direction A stays.
Every token below is declared in `sijilna-tokens.css` and printed on
`/sijilna/design/tokens` in both light and dark.

### Token tiers (IBM Carbon)

The token file is declared in three tiers, marked at each block:

| Tier | What it holds | Naming |
| ---- | ------------- | ------ |
| global | raw scales and measures with no usage role: primary/neutral ramps, type scale, radii, spacing, motion, icon sizes/strokes, blur, z-index, line-height ratios | `--sijilna-<group>-<step>-<role>` |
| alias | roles and states read by meaning: semantic triples, action, link, focus, surfaces, borders, text, table head/row states, header, elevation | `--sijilna-<role>` |
| component | values only one component consumes: modal size steps, table geometry, the tag palette, density modes | `--sijilna-<component>-<part>` |

### Added groups (source value -> token -> value)

| Group | Tier | Source value | Our token | Value | Count |
| ----- | ---- | ------------ | --------- | ----- | ----- |
| Spacing scale | global | Twenty `--t-spacing-multiplicator: 4`; `--t-spacing-0..26` (4 px steps) | `--sijilna-spacing-multiplicator`; `--sijilna-spacing-0..26` | `4`; `0px`, `4px`, ... `104px` (`step x 4 px`) | 28 |
| Motion | global | Twenty `--t-animation-duration-instant/fast/normal/slow: 0.075 / 0.15 / 0.3 / 1.5` | `--sijilna-animation-duration-{instant,fast,normal,slow}` | `75ms` / `150ms` / `300ms` / `1500ms` | 4 |
| Icon sizes and strokes | global | Twenty `--t-icon-size-sm/md/lg/xl: 14 / 16 / 20 / 24`; `--t-icon-stroke-sm/md/lg: 1.6 / 2 / 2.5` | `--sijilna-icon-size-{sm,md,lg,xl}`; `--sijilna-icon-stroke-{sm,md,lg}` | `14px` / `16px` / `20px` / `24px`; `1.6` / `2` / `2.5` | 7 |
| Blur tiers | global | Twenty blur radii 6 / 12 / 20 px | `--sijilna-blur-{light,medium,strong}` | `blur(6px)` / `blur(12px)` / `blur(20px)` | 3 |
| Z-index ladder | global | Carbon `$z-indexes`: hidden `-1`, footer `5000`, overlay and floating `6000`, header `8000`, modal `9000`, dropdown `9100`; Twenty `--t-last-layer-z-index: 2147483647` | `--sijilna-z-index-{hidden,footer,overlay,header,modal,dropdown,last-layer}` | `-1`, `5000`, `6000`, `8000`, `9000`, `9100`, `2147483647` | 7 |
| Text line-height ratios | global | Twenty `--t-text-line-height-lg: 1.5`; `--t-text-line-height-md: 1.1` | `--sijilna-text-line-height-{lg,md}` | `1.5`, `1.1` | 2 |
| Modal size steps | component | Twenty `--t-modal-size-sm/compact/md-width: 300 / 360 / 400px`, `-lg-width: 53%`, `-xl-width/height: 1200 / 800px` | `--sijilna-modal-width-{sm,compact,md,lg,xl}`; `--sijilna-modal-height-xl` | `300px` / `360px` / `400px` / `53%` / `1200px`; `800px` | 6 |
| Table geometry | component | Twenty `--t-table-horizontal-cell-padding: 8px`, `-margin: 8px`, `--t-table-checkbox-column-width: 32px` | `--sijilna-table-horizontal-cell-padding`, `-cell-margin`, `--sijilna-table-checkbox-column-width` | `8px`, `8px`, `32px` | 3 |
| Elevation tiers (new) | alias | Twenty `--t-box-shadow-sidebar: -4px 4px 4px 0px rgba(0,0,0,0.005)`, `--t-box-shadow-bottom-panel: 0px 0px 20px 0px 0.1`; dark sidebar `0.03` | `--sijilna-elevation-sidebar`, `--sijilna-elevation-bottom-panel` | light `-4px 4px 4px 0 rgba(0, 0, 0, 0.005)` / `0 0 20px 0 rgba(0, 0, 0, 0.1)`; dark sidebar `0.03` | 2 |
| Tag tokens | component | Twenty's 60-token tag group (30 names x text/background), mapped onto Direction A roles | `--sijilna-tag-text-<name>`, `--sijilna-tag-bg-<name>` | role pairs below, light and dark hex | 60 |
| Third density level | component | Carbon compact / default / tall; Direction A's 52 / 38 px rows win | `.sijilna-density-tall` block: 8 density tokens | row 64px, padding 20/20px, control 48px, Latin 15/24, Arabic 17/30 | 8 (class block) |

Tag role mapping (the 30 names each take their role's Direction A light/dark pair):

| Role | Tag names | Light text / bg | Dark text / bg | Direction A source |
| ---- | --------- | --------------- | -------------- | ------------------ |
| neutral | gray, mauve, slate, sage, olive, sand | `#5A6472` / `#F1EDE6` | `#D2CAC1` / `#0A1B2C` | `text-secondary` / `surface-sunken` |
| primary | cyan, turquoise, sky, blue | `#326084` / `#E0ECF5` | `#ACC7DF` / `#0B3C5D` | `link` / `row-selected` |
| success | jade, green, grass, mint | `#1F6956` / `#EDF7F4` | `#9FD7C6` / `#16352C` | success triple |
| warning | bronze, gold, brown, orange, amber, yellow | `#85581B` / `#FCF5E9` | `#EDC68C` / `#32260F` | warning triple |
| danger | tomato, red, ruby, crimson | `#99393B` / `#FDF1F1` | `#F2A6AC` / `#3A1D21` | danger triple |
| info | pink, plum, purple, violet, iris, lime | `#3B5F7B` / `#EFF5FB` | `#A9C9E4` / `#16293C` | info triple |

Tags keep hex because no Tailwind utility resolves to them; the 60 dark values are
restated inside `.dark`, since a custom property declared on `:root` resolves its
`var()` at `:root` and would not flip in a dark subtree.

### Collisions and what was kept

| Reference value | Collides with (Direction A) | Kept |
| --------------- | --------------------------- | ---- |
| Twenty `--t-box-shadow-light`, `-strong`, `-super-heavy` (light/dark) | `--sijilna-elevation-1..3`: three navy shadows at 4-10% light, authored dark opacities | Direction A's three elevations; only Twenty's sidebar and bottom-panel tiers were added |
| Twenty `--t-text-line-height-lg: 1.5`, `-md: 1.1` | A.5 role line-heights (body 14/22, Arabic body floor 16/28 at weight 500) | A.5 line-heights for every role and the 16 px Arabic floor; the ratios are generic tokens for prose and single-line labels |
| Twenty `--t-table-horizontal-cell-padding: 8px`, `-margin: 8px` | A.8 density cell padding inline `16px` / `12px` | A.8 density padding is the outer cell rhythm; the table token is the inner gutter |
| Twenty 4 px spacing steps | A.8 density padding and control heights | A.8 density values stay verbatim; spacing is the global measure scale |
| Twenty/Carbon compact-default-tall density | A.8 comfortable `52px` / compact `38px` rows | A.8's 52 / 38 px rows stay the first two levels; tall is the added third level, authored from A.5 body-lead values (15/24 Latin, 17/30 Arabic) and Carbon's 48 px tall control |
| Twenty tag colours (display-p3 palette) | Direction A semantic triples and role pairs | Direction A's colours, mapped by role above; no Twenty colour value is copied |
| Twenty blur filters include `contrast(50%)` light / `contrast(100%)` dark | Direction A has no blur decision | Radius only (`blur(6/12/20px)`); the contrast chain is glass styling and is not a tier |

Source values were read from the cached reference files
`/var/tmp/pi-scratch/twenty-light.css` and `/var/tmp/pi-scratch/twenty-dark.css`, and
Carbon's layering map from `@carbon/styles` `scss/utilities/_z-index.scss` (Carbon
tiers: hidden, footer, overlay/floating, header, modal, dropdown; overlay and
floating share `6000` and carry one token). Twenty's `--t-spacing-0_5`/`1_5` half
steps and steps `27..32` exist in the cached file but the recorded gap row names
`--t-spacing-0..26`, so only that range is mapped; Twenty's underline shadow and
fullscreen modal calc are likewise outside the gap table and not added.

## Surface restyle (crm-7qu.13)

The surfaces slice 3 restyled read the alias tokens straight from the brand package's own
override views, as Tailwind arbitrary utilities, so the token a surface consumes is named at
that point of use. No core view and no line of `app.css` was edited.

| Surface | Mechanism in the brand view | Token(s) |
| ------- | --------------------------- | -------- |
| page canvas | `bg-[var(--sijilna-surface-canvas)]` on the shell body, the shell content column and the anonymous layout body | `--sijilna-surface-canvas` (paper `#FAF7F1`, dark `#031526`) |
| app header bar | `bg-[var(--sijilna-header-bar)]` on the bar; the cream text colour sits on the logo group and the action group, never on the bar itself, so the search icons inside the white field keep the body ink | `--sijilna-header-bar`, `--sijilna-header-text` |
| header hairline | `border-[var(--sijilna-header-border)]` | `--sijilna-header-border` (new: `#002843`, dark `#445162`) |
| auth card | `bg-[var(--sijilna-surface-card)] border border-[var(--sijilna-border-subtle)] rounded-[var(--sijilna-radius-lg)] shadow-elevation-2` | surface, border, radius, elevation |
| cards in the core views | the `.box-shadow` class 55 core card containers already carry, defined by a Tailwind plugin | `--sijilna-elevation-1` |
| auth type roles | `.sijilna-type-display`, `-body`, `-small` in the anonymous layout; `:lang(ar)` reads the `-ar` column | A.5 role tokens |
| links and marks | `text-[var(--sijilna-link)]`, `hover:text-[var(--sijilna-link-hover)]`, `fill-[var(--sijilna-text-muted)]` | alias tokens |

### The two additions in `tailwind.config.js`

- `theme.extend.boxShadow` maps `shadow-elevation-1..3` onto the elevation tokens. An
  arbitrary `shadow-[var(--sijilna-elevation-2)]` does NOT work: Tailwind reads an
  arbitrary shadow whose value is a `var()` as a shadow COLOUR and emits only
  `--tw-shadow-color`, so the card renders with no shadow at all (measured in the built CSS).
- the `plugins` entry defines `.box-shadow`. `app.css` never declares that class, so every
  card in the core views shipped with its border and no elevation; defining the class in the
  map is how this slice reached a core surface without editing it.

### Not reachable without editing core

Named with the file that blocks them, for the bead that owns the cut:

| Blocked | File and rule | Status |
| ------- | ------------- | ------ |
| A.5 role line-heights on a `<p>` | `packages/Webkul/Admin/src/Resources/assets/css/app.css` `p { @apply text-[14px] !leading-[17px]; }` - the `!important` beats an inline style, so the auth views use `<h1>`/`<div>` for role text and core `<p>` copy keeps 17px | closed by `crm-7qu.14` (core edit, `rebrand-boundary.md`) |
| dark-mode icon colour inside the navy header | `app.css` `html.dark [class^="icon-"] { color: #d1d5db }` - the selector outranks a utility on the icon, so the search, bell and theme glyphs read neutral grey in dark rather than `--sijilna-header-text` | closed by `crm-7qu.14` (colour is now `inherit`) |
| skeleton surfaces | `app.css` `.light-shimmer-bg` / `.shimmer` literal `#f6f6f6`/`#f0f0f0`/`#1f2937`/`#1a2232` | closed by `crm-7qu.14` (surface tokens) |
| scrollbar chrome | `app.css` `::-webkit-scrollbar` and `.journal-scroll` literal `#f1f1f1`/`#888`/`#fff`/`#e9e9e9` | closed by `crm-7qu.14` (surface/border tokens) |
| the Arabic body floor on the sign-in form | `packages/Webkul/Admin/src/Resources/views/components/form/control-group/{label,control}.blade.php` set `text-sm font-normal`, so labels and inputs stay below 16px/500 in Arabic until the component slice (`crm-7qu.14`) | closed by `crm-7qu.14` through the `text-sm font-normal` role map, no blade edit |
| the configured logo on the sign-in screens in dark | `tests/Feature/DemoPolishOriginAndCalendarTest.php:94` pins the sign-in logo to `/storage/<configured path>`, so the brand's navy-on-paper raster still shows as a paper plate on the dark canvas instead of the reversed cut the header uses | pinned by that test, not a token gap |
| the sidebar surface and its collapse control | `packages/Webkul/Admin/src/Resources/views/components/layouts/sidebar/desktop/index.blade.php` is core; it is already token-correct through the palette map (`bg-white`, `dark:bg-gray-900`, `border-gray-300`, `bg-brandColor`) and needed no edit | closed - already token-correct through the palette map |

## Component restyle (crm-7qu.14)

Slice 4a restyled the datagrid, form controls, empty states, buttons and badges from the token
layer with **one** core file edited (`Admin/src/Resources/assets/css/app.css`, recorded in
[rebrand-boundary.md](rebrand-boundary.md)) and no view rewritten.

### How the component rules reach core markup

`BrandingServiceProvider` serves `sijilna-tokens.css` as a `<link>` in the layout `<head>`, **before**
the Vite bundle. A tie on source order is therefore lost, so every component rule wins on
**specificity** (`body .table-responsive .row` = 0,2,1 against `py-4`'s 0,1,0; the dark hover rules
carry `html.dark` to outrank Tailwind's `:is(.dark *)` at 0,3,0). No `!important` is used except two
that face an `!important` that is already in the markup or in Tailwind's own output.

| Component | Tokens consumed | Mechanism |
| --------- | --------------- | --------- |
| datagrid rows and header | `--sijilna-density-row-height` / `-cell-padding-block` / `-cell-padding-inline` read **at the element** (so a density subtree moves the grid), `--sijilna-datagrid-head-bg` / `-head-text` / `-row-border` / `-row-hover`, `--sijilna-table-checkbox-column-width` | `.table-responsive .row` and `.row.bg-gray-50` rules |
| filter chip | `--sijilna-datagrid-chip-bg` / `-text` / `-border` | the shared `bg-sky-100` class (filter drawer, kanban filter, mega-search hit list) |
| pagination, view switcher | `--sijilna-density-control-height`, `--sijilna-button-radius`, `--sijilna-border-default/strong` | `.toolbarRight button` / `[role=button]` |
| form controls | `--sijilna-control-radius` / `-border` / `-bg` / `-text` / `-placeholder` / `-error-border`, `--sijilna-disabled-*` | element-scoped `input`/`select`/`textarea` rules |
| element text roles | `text-sm font-normal` = body role, `text-base font-semibold` = H3 role | two `.pair.pair` role maps (150 elements reached with no view edit) |
| buttons | `--sijilna-action-*`, `--sijilna-on-action`, `--sijilna-action-danger-bg`, `--sijilna-button-*` | `.primary-button`, `.secondary-button`, `.transparent-button` |
| badges, tags | `--sijilna-success/danger-*`, `--sijilna-badge-radius`, `--sijilna-tag-*`, the `--sijilna-tag-bg/text-<name>` pairs | `.label-active` / `.label-inactive`, the tag chip, and an inline-style match for the six stored tag hexes |
| empty state | `--sijilna-empty-state-*` | the datagrid no-records row (`.row.text-center`) |
| shadow scale | `--sijilna-elevation-1..3` | `shadow` / `-sm` / `-md` / `-lg` / `-xl` rules, plus the four arbitrary `shadow-[...]` hexes matched by class-attribute tail |

### Not reached in 4a (they belong to a later slice)

| Item | Where |
| ---- | ----- |
| record detail, kanban and dashboard surfaces | closed by `crm-7qu.19` (slice 4b, below) |
| full logical-property pass over the existing physical utilities (`ltr:`/`rtl:` pairs, `pl-`/`pr-`) | closed by `crm-7qu.16` (slice 6, below) |
| dark-mode parity audit of the new component tokens | `crm-7qu.15` |
| the tags component's own six-colour swatch dots (`backgroundColors` in `components/tags/index.*`) | still the stored Tailwind hexes; only the chip itself reads the tag tokens |
| `flash-group` info toast `#0E90D9` | accepted residual, `rebrand-boundary.md` |

## Component restyle, slice 4b (crm-7qu.19)

Slice 4b restyled the remaining three CRM archetypes - record detail, kanban and dashboard - from
the same token layer with **no** core view and **no** core stylesheet edited. It adds a second
component-token group and a component-rules block to
`packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css`; the mechanism is slice 4a's
(specificity wins because the token stylesheet is linked before the Vite bundle), with one addition:
the new rules select on attribute tokens (`[class~="…"]`), which match one whitespace-separated
class token whole, so a rule reaches a core element written as `h-[74px]` or `lg:sticky` without
escaping Tailwind's arbitrary-value syntax and without depending on class order.

| Component | Tokens consumed | Mechanism |
| --------- | --------------- | --------- |
| record side panel | `--sijilna-panel-radius` / `-bg` / `-border` / `-divider` | the `lg:sticky` + `lg:top-[73px]` panel and its direct section divs |
| identity block and panel headings | A.5 H1 (record name) and H3 (panel `h4`) roles | the panel's `h1`/`h3.font-bold` and `h4` |
| action row (note / file / mail / activity) | `--sijilna-activity-action-width` `-height` `-radius` `-gap` `-icon-size`, A.5 body role | `button[class~="h-[74px]"][class~="w-[84px]"]` and its icon `span` |
| field groups | `--sijilna-field-row-gap`, `--sijilna-field-value-height`; caption label / body value roles | `[class~="grid-cols-[1fr_2fr]"]` label + value, `[class~="h-[34px]"]` row height |
| relationship tables | `--sijilna-datagrid-head-bg` / `-head-text` / `-row-border`, A.5 caption and body roles | `[data-e2e-shared-table]` thead/th/tbody tr/td |
| activity timeline | `--sijilna-timeline-icon-size` `-icon-glyph` `-entry-radius` `-entry-padding` `-entry-gap` `-rail-width` `-rail`, caption timestamps | the `animate-[on-fade…]` list chain `> .flex.flex-col.gap-4 > .flex.gap-2` |
| kanban column | `--sijilna-kanban-column-width` `-bg` `-border` `-radius` `-gap`, `--sijilna-kanban-gutter`, `-header-padding-*`, `-body-gap` `-body-padding` | scoped under the board `[class~="max-h-[calc(100vh-300px)]"]` |
| kanban stage header | A.5 H3 (stage name) and caption (count/total) roles | the column's `py-3` header spans |
| kanban progress bar | `--sijilna-kanban-progress-height` `-track` `-fill` | the column's `h-1 w-36` bar |
| kanban column scrollbar | `--sijilna-kanban-scrollbar-width` `-thumb` `-track` | `::-webkit-scrollbar*` on the column body |
| deal card | `--sijilna-kanban-card-bg` `-border` `-radius` `-padding` `-gap` `-elevation` `-drag-elevation`, H3 title, caption name/company, `--sijilna-tag-*` geometry/pair, `--sijilna-avatar-size` | `a.lead-item` and its `> p`, `span.text-xs`, `span.text-[10px]`, `[class~="rounded-xl"]` chips, `[class~="min-w-9"]` avatar |
| drag-over / ghost state | `--sijilna-kanban-ghost-bg` `-border` | `body .draggable-ghost` outranks `app.css`'s `.draggable-ghost` (which carries the literal `#e0e7ff`) |
| empty kanban column | empty-state tokens + H3/small roles | `[class*="!text-base font-semibold"]` / `[class*="!text-sm text-gray-400"]` with `!important` against the markup's own `!important` utilities |
| dashboard grid gutters | `--sijilna-dashboard-gutter` | `[class~="mt-3.5"][class~="flex"][class~="gap-4"]` and its `gap-4` descendants |
| KPI / stat cards | `--sijilna-kpi-bg` `-border` `-radius` `-padding-block` `-padding-inline` `-gap` `-elevation` `-delta-up` `-delta-down`; caption label, display value | `[class~="px-4"][class~="py-5"]` cards and their label/value/delta |
| chart cards | `--sijilna-chart-card-bg` `-border` `-radius` `-padding` `-gap` `-elevation`, primary-ink title | the `grid gap-4 … bg-white rounded-lg` card, the `box-shadow … bg-white rounded-lg p-4` card, and their titles |
| chart legends | `--sijilna-chart-legend-gap` `-swatch` `-swatch-radius`, caption labels | `[class~="justify-center"][class~="gap-5"]` and its `p.text-xs` / `span.h-3.5` |
| leads-by-stage widget | `--sijilna-chart-widget-divider`, body role | the `li[class~="pb-[9px]"]` rows |
| top persons / products rows | `--sijilna-datagrid-row-hover` | `a[class~="last:border-b-0"]:hover` inside a chart card |
| empty states with an action | `--sijilna-empty-state-radius` `-padding-inline` `-title-size/-line-height/-weight` (+ `-ar-*`), the 4a `--sijilna-empty-state-*` tokens | `[class~="justify-items-center"][class~="gap-3.5"]` placeholder blocks (dashboard cards, products/quotes panels, empty kanban column, empty activities) |
| brand-colour ink in dark | `--sijilna-link` | `html.dark body .text-brandColor` and `!text-brandColor` (the configured brand navy is mode-invariant and fails contrast on the dark surface) |
| kanban card in dark | `--sijilna-kanban-card-*`, `--sijilna-text-primary` | out-ranks `app.css`'s `!important` `.dark\:bg-gray-400` neutral-800 fill with `html.dark body … a.lead-item` (0,3,3 against 0,2,0) |

### Not reached in 4b (recorded for the bead that owns the cut)

| Item | Where |
| ---- | ----- |
| a collapse/expand control on a kanban stage | there is none in the core kanban markup (`leads/index/kanban.blade.php` has only the stage header, the add button and the total/progress row), so there is nothing to restyle |
| a dedicated column drag-over class | vuedraggable (SortableJS) exposes only `draggable-ghost` (styled here) and the default `sortable-chosen`/`sortable-drag`/`sortable-placeholder` on the item; no class lands on the target column, so the ghost is the drop affordance this slice styles |
| a dashboard chart empty state's action | the five dashboard empty states carry no action button in the core markup; the action-carrying empty states (`secondary-button`, restyled in 4a) are the products and quotes relationship panels and an empty kanban column |
| full logical-property pass over the existing physical utilities (`ltr:`/`rtl:` pairs, `pl-`/`pr-`) | closed by `crm-7qu.16` (slice 6, below) |
| dark-mode parity audit of every new component token | `crm-7qu.15` (this slice restated every alias whose meaning changes in `.dark` and verified the three archetypes in Chromium) |
| `.text-brandColor` outside the three archetypes (mail, settings, products, etc.) | the dark brand-ink rule is global because the brand colour is mode-invariant; any surface it moves in dark is an intended contrast fix |
| the tags component's own six-colour swatch dots | still the stored Tailwind hexes (as in 4a) |
| `flash-group` info toast `#0E90D9` | accepted residual, `rebrand-boundary.md` |

## Dark-mode parity audit (crm-7qu.15)

Slice 5 audited every token in the `:root` block of `sijilna-tokens.css` against the `.dark`
block and then proved the result in Chromium on `:8002` across the three archetypes, the
anonymous surfaces and the design-tokens review page.

### The matrix

Parsed from the stylesheet (`:root` slice, `.dark` slice). A token is either **restated** in
`.dark`, **mode-neutral** because the mode picks its step in the view (the two ramps) or because
a filled control carries its own background, or **missing** (none).

| Group | Tokens | Restated in `.dark` | Mode-neutral | Missing |
| ----- | -----: | ------------------: | -----------: | ------: |
| primary and neutral ramps (`-50..950-rgb` channel scales) | 22 | 0 | 22 | 0 |
| semantic triples (success, danger, warning, info — value and `-rgb`) | 24 | 24 | 0 | 0 |
| action, link, focus, on-\*, disabled | 14 | 13 | 1 | 0 |
| surface, border, text, table, row, header | 16 | 16 | 0 | 0 |
| tag families (24 families, bg + text) | 60 | 60 | 0 | 0 |
| elevation | 5 | 5 | 0 | 0 |
| component aliases (control, datagrid, empty-state, panel, timeline, kanban, kpi, chart) | 40 | 40 | 0 | 0 |
| **colour total** | **181** | **158** | **23** | **0** |

The stylesheet holds 378 `:root` tokens; 181 are colour-bearing once `var()` chains are
resolved (hex, `rgb()`, or a bare channel triple), and the other 197 are measures. The 158 `.dark`
declarations are exactly the 158 restated colour tokens — no measure is restated, and no dark
token is dark-only. The 23 mode-neutral colour tokens are the 22 ramp channel scales, which the
views step per mode, and `--sijilna-action-danger-bg` (`#99393B`), whose filled control carries
its own background (white on it measures 6.99:1 on any canvas). A transitive alias scan found
**0 stale aliases** — every alias whose meaning changes in dark is re-declared in `.dark`,
because an alias declared on `:root` resolves its `var()` at `:root` and would otherwise keep the
light value in a dark subtree.

### What the file audit could not see, and the rules that close it

Every gap the browser found belonged to the second class: a core view naming a light-mode value
whose dark outcome broke. All are fixed as `html.dark` rules in the token stylesheet or in
Brand-package views; no core view and no core stylesheet was edited.

| Gap | Where it came from | Rule |
| --- | ------------------ | ---- |
| inherited body ink stayed neutral-800 in dark | `app.css` `body { @apply ... text-gray-800 }` has no dark variant, and `html.dark [class*=" icon-"] { color: inherit }` outranks the icon's own `dark:text-*` | `html.dark body { color: var(--sijilna-text-primary) }` |
| powered-by footer brand name navy on near-black (~1.3:1) | `general.settings.footer.label` was stored HTML with an inline `color: rgb(11,60,93)` span; since 2026-12-20 the shipped credit is plain text, and the rule still covers an operator's rich-text credit | `html.dark body div[class~="fixed"][class~="bottom-0"][class~="left-0"][class~="right-0"] p, … p * { color: var(--sijilna-text-secondary) !important }` |
| reached/lost stage strip white on mint (1.61:1) | `leads/view/stages.blade.php` `!bg-green-500` resolves to the success *text* role under the palette map, and the inner `dark:text-white` overrides the parent's `dark:text-gray-900` | `html.dark body .stage[class~="!bg-green-500"]` and `[class~="!bg-red-500"]` take `--sijilna-success-bg`/`-text` and `--sijilna-danger-bg`/`-text`, chevrons included; the won/lost toggle is the same rule on `div[class~="min-w-24"]` |
| cyan/blue record action buttons stayed light | blue/sky/cyan map to the mode-neutral primary ramp and those two buttons carry no dark step | `html.dark body button[class~="h-[74px]"][class~="w-[84px]"]:is([class~="bg-cyan-200"], [class~="bg-blue-200"])` takes primary-950 bg with primary-200 ink; the timeline type discs and the blue avatar chip follow |
| disabled lookup control stayed paper | `bg-gray-50` with no dark pair on a `div.justify-between` | `html.dark body .justify-between[class~="bg-gray-50"]` takes `--sijilna-disabled-bg`/`-text` |
| 404 illustration was a white square | vendor `error.svg` has a baked white `<rect>` background | `html.dark body .sijilna-error-illustration { filter: invert(1); mix-blend-mode: screen }` on a class added to the Brand `errors/index.blade.php` |
| login/forgot/reset logo stayed the cream PNG | the configured logo branch of the Brand session blades took `storedUrlPath` regardless of the `dark_mode` cookie | the cookie now selects the reversed wordmark; the light request still returns the `/storage/` path `DemoPolishOriginAndCalendarTest` pins |
| help CTA was light-blue text on white in dark | Brand `help/index.blade.php` used `bg-white text-brandColor`, and the global dark brand-ink rule moved the text to the link colour | the anchor takes `action-secondary-bg` / `action-secondary-text` (identical in light, theme colours in dark) |
| public web form left a white card on a pastel page | the form builder stores light-mode surface/text colours per form and the WebForm bundle has its own stock-palette build, so inline colours outranked every dark utility | the Brand web_form layout links the token stylesheet, the Brand preview blade drops the stored background/title colours in dark and picks the reversed wordmark, the Brand `control-group/label` drops the inline label colour in dark, and `html.dark` rules map the page/card/inputs/labels to tokens; the configured submit button keeps its own fill |

### Accepted dark-mode residuals

- Stored tag colours: the kanban tag chips and the mail list's tag pill read `tag.color` straight
  from `tags` and index a light-pastel text map, so the saturated hexes the demo data holds
  (`#16a34a`, `#2563eb`, `#dc2626`, `#7c3aed`, `#ea580c`, `#0891b2`) get dropped text colour and sit
  at 2.0–3.2:1 **in both modes**. A stored-colour mapping gap, not a dark token gap.
- The disabled lookup control's placeholder ink (`#8E847F` on the disabled fill `#2A3B4E`) sits
  at 3.1:1 in dark; it is disabled-state text, which WCAG 1.4.3 exempts, and it was the same in
  light before the rule moved the fill to `--sijilna-disabled-bg`.
- Primary-family text utilities `500..900` without a `dark:` variant (`text-blue-600`,
  `text-cyan-900`, …) compute the primary-600 step on a dark card (~3.2:1). A blanket override
  would need `!important` against the `dark:!text-*` utilities and reach many core views.
- The import wizard's blue icon chips (`bg-blue-200 text-blue-600 dark:!text-blue-600`) are the
  same mode-neutral-ramp pattern as the fixed chips, left as a documented residual on a surface
  outside the three archetypes.
- The design-tokens review page renders both light and dark panels side by side on a light
  chrome; its `.dark` wrapper is an internal panel, not the `html.dark` mode.

## Arabic RTL pass, slice 6 (crm-7qu.16)

Branch `feat/rtl-pass` (base `4ab1fd4a4`), 2026-12-20. One pass over the stylesheets we own plus a
brand-served mirror block; **no core view was rewritten**, so the 513 physical direction utilities
the 207 core views carry are mirrored from outside, not edited away.

| File | Change |
| ---- | ------ |
| `packages/Webkul/Admin/src/Resources/assets/css/app.css` | **core edit**, recorded in [rebrand-boundary.md](rebrand-boundary.md): the sidebar corner clip, the stage chevron and the select arrow. 7 physical direction declarations → 0, 5 logical → 15 |
| `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css` | appended **RTL MIRROR** block (175 lines, 84 logical declarations, 0 physical): every bare physical utility class the core views carry, mirrored under `html[dir="rtl"]` by exact class token; the block also carries pair rules for the spacing combinations, the `> :nth-child(3)` drawer panel mirror, and the directional-icon reflections |
| `tests/Feature/RtlMirrorStylesheetTest.php` | guard (4 cases): no physical direction declaration in either stylesheet; every mirror rule scoped to `html[dir="rtl"]` with declarations; every bare physical utility occurrence in the Admin, Brand and WebForm views (static double/single quoted classes, `:class` string literals, `$attributes->merge` bags and `@class` arrays) resolved against an exact mirror rule for its class combination or the recorded skip list; and the built admin stylesheet serving `.dark[dir=rtl] .stage:before` and `[dir=rtl] .custom-select` |

### Measured before / after

| Measure | Before | After |
| ------- | ------ | ----- |
| `app.css` physical direction declarations | 7 (`right` 2, `border-right` 3, `left` 1, `margin-left` 1) | 0 |
| `app.css` logical declarations | 5 | 15 |
| `sijilna-tokens.css` physical / logical declarations | 0 / 8 | 0 / 92 |
| core-view physical direction utilities | 513 in 14 families | 513, unchanged (no view edited) |

### Physical utilities in the core views

| Family | Total | Bare (no variant) | `ltr:`/`rtl:` paired | Other variant | Bare tokens |
| ------ | ----- | ----------------- | -------------------- | ------------- | ----------- |
| `ml-*` | 58 | 18 | 40 | 0 | `ml-1`, `ml-4` |
| `mr-*` | 43 | 2 | 41 | 0 | `mr-1` |
| `pl-*` | 70 | 35 | 35 | 0 | `pl-10`, `pl-2`, `pl-2.5`, `pl-4`, `pl-7`, `pl-8`, `pl-[2px]` |
| `pr-*` | 48 | 13 | 35 | 0 | `pr-10`, `pr-3`, `pr-4`, `pr-6` |
| `text-left` | 41 | 13 | 28 | 0 | `text-left` |
| `text-right` | 48 | 19 | 28 | 1 | `text-right` |
| `left-*` | 47 | 5 | 42 | 0 | `left-0`, `left-1/2`, `left-[6px]` |
| `right-*` | 67 | 25 | 42 | 0 | `right-0`, `right-1`, `right-1.5`, `right-2`, `right-3`, `right-7`, `right-8`, `right-[6px]` |
| `float-*` | 1 | 1 | 0 | 0 | `float-right` |
| `rounded-l/r-*` | 70 | 25 | 38 | 7 | `!rounded-l-none`, `!rounded-r-none`, `rounded-l-none`, `rounded-r-lg`, `rounded-r-none` |
| `border-l/r-*` | 8 | 3 | 5 | 0 | `border-l`, `border-l-2`, `border-l-brandColor` |
| `space-x-*` | 5 | 5 | 0 | 0 | `space-x-1` |
| `translate-x-*` | 6 | 3 | 3 | 0 | `translate-x-0` |
| `bg-gradient-to-*` | 1 | 1 | 0 | 0 | `bg-gradient-to-r` |
| **total** | **513** | **168** | **337** | **8** | |

**The mechanism:** a brand-served rule per exact class token (`html[dir="rtl"] [class~="pl-2.5"]`),
the selector trick slice 4a/4b used. `[class~="…"]` matches one whitespace-separated class token
whole and never the `rtl:pl-8` / `ltr:pl-2.5` token of a view that already pairs its own variants,
so 337 already-direction-aware utilities (in 53 files) keep their own answer and only the 168 bare
ones are mirrored. Specificity (0,2,1) beats the compiled utility's (0,1,0); the token stylesheet
is linked before the Vite bundle and wins on specificity rather than order. One-sided Tailwind
spacing utilities compile to physical declarations, so the mirrors state the base side explicitly
with pair rules (`pl-4` with `px-3`, `pl-8`/`pl-10` with `p-2`, `pr-10` with `px-2.5`, `pl-7` with
`pr-4`) and the guard test resolves every view occurrence against them; the drawer/modal headers
(real markup `p-3 pr-10` and `px-4 py-3 pr-10`, each containing a `right-2` close control) keep
their physical right reserve and are matched by
`html[dir="rtl"] [class~="pr-10"][class~="p-3"]:has(> [class~="right-2"])` / the `px-4`
counterpart. Every direction declaration is logical (`padding-inline`, `margin-inline`,
`inset-inline-*`, `border-inline-*`, `border-{start,end}-{start,end}-radius`, `text-align:
start|end`, `float: inline-end`), and the icon reflections add `transform: scaleX(-1)` / `display:
inline-block`.

**Deliberately not mirrored**, with the reason at the rule:

| Utility | Why |
| ------- | --- |
| `left-1/2 -translate-x-1/2` | centres the element; `translate-x-0` is a transition endpoint |
| `left-0 right-0`, `left-[6px] right-[6px]` | identity pins — they pin both edges, so the mirror is the same box; `left-0 right-3` has its own pair rule (`inset-inline-start: 0; inset-inline-end: 0.75rem`) |
| `pr-10` (2 header occurrences) | the drawer and modal header's **physical right** reserve for a close control those two components pin to the physical right in both directions (`components/drawer/index.blade.php`, `components/modal/index.blade.php`): the header rule `html[dir="rtl"] [class~="pr-10"][class~="p-3"]:has(> [class~="right-2"])` (and its `px-4` counterpart) restates that reserve as inline-start, and `html[dir="rtl"] [class~="pr-10"] > [class~="right-2"]` keeps the close control pinned on the right. The two mail search inputs (`px-2.5 ... pr-10`) are not headers and take the pair rule `padding-inline: 0.625rem 2.5rem` |
| `rounded-l/r-*` with no paired outer radius | off controls the rule squares the mirrored side and restores the other side to `0` (or `0.25rem` when the element also names `rounded`). On `input`/`select`/`textarea` the token layer's A.7 control-radius rule (`border-radius: var(--sijilna-control-radius)` = 6px, specificity 0,4,2) wins in both directions, so these mirrors are dead on controls; the `!`-important pair is the inline email/phone control group, where the restored side is that 6px control radius. The `[&>:nth-child(3)]:!rounded-l-none` mirror selects the drawer's third child panel |

The `.stage` chevron keeps two pseudo-elements (`.stage::after` LTR, `[dir="rtl"] .stage::before`)
because the stage Vue classes paint the reached-stage fill by name (`ltr:after:bg-*`,
`rtl:before:bg-*`); only the geometry became logical. The dark rule that the RTL chevron never had
was added, so a reached stage in dark Arabic no longer draws a light cut-out. `.custom-select` keeps
`background-position-x` (CSS has no logical background-position) with the RTL override reading `10px`.

**How LTR was proved untouched:** no committed baseline is LTR (all 72 baselines under
`tests/e2e-pw/visual/baselines` are `ar-*`), so the proof is a 43-element static fixture rendered
`dir="ltr"` in Chromium against the HEAD bundle + HEAD token stylesheet and then against the rebuilt
ones: **0 computed-style differences** across every longhand property of every element and its
`::before`/`::after`, and a byte-identical screenshot. On the dashboard, routing the token stylesheet
back to HEAD and the whole bundle back to HEAD produced byte-identical captures too. The mirror
block is additionally provably inert in LTR: every one of its rules starts with `html[dir="rtl"]`
(pinned by the guard test), and the admin layouts render `dir="ltr"` for every locale but `ar`/`fa`.

**RTL verified in Chromium** (`ar`, `:8010`, light and dark, 360/768/1440): 23 geometry checks pass -
`dir="rtl"`, the sidebar at the right edge, the datagrid's columns descending right-to-left with the
checkbox column rightmost, the record side panel at the RTL inline-start, kanban stages in RTL order,
the mobile sidebar and filter drawer pinned to the right, the modal and toast horizontally centred,
RTL inputs with labels and validation text at inline-start, and the date-range panel opening inside
the viewport. The only RTL pixels that moved between before and after are the intended mirrors
(record-detail stage chevrons and field-row padding, the drawer's submenu strap, the form's control
padding); the dashboard's 212 differing pixels were 1-px canvas anti-aliasing and vanish when the
change is reverted in the browser.

### Arabic typography check (what the references render today)

Fetched 2026-12-20. Only what was actually retrieved is cited; the two commercial pages serve their
type scale from external bundles we did not execute, so their pixel sizes are **not** verified.

| Reference | URL | Verified |
| --------- | --- | -------- |
| IBM Carbon, RTL | <https://www.ibm.com/standards/carbon/guidelines/right-to-left> | Mirror directional icons (back/forward arrows, text-alignment, movement); **never** mirror logos, clock icons, right-handed object icons, icons with words, slashed icons, media-player controls, data visualisation, or numerical digits (phone numbers, addresses, dial codes). Tables mirror their columns, calendars mirror (Sunday on the far left), form fields and RTL text right-align, timelines/progress mirror. "Avoid bold typefaces" for Arabic. |
| Wafeq | <https://www.wafeq.com/ar-eg> | `<html lang="ar" dir="rtl">`, a `font-feature-settings: 'ss01'` root class, Arabic copy with **Western (Latin) digits** - "14 يوماً", "18,000+ شركة", "4.8" - and short unvocalized headlines. Pixel sizes not verified. |
| Zid | <https://zid.sa/ar/> | Arabic copy with Western digits ("40 ضعف", "30%", "20 ألف", "25 منتج", "24 ساعة"); the served document declares `lang="en"` and **no `dir` attribute at all** - we deliberately differ: every layout we own renders `lang` and `dir` server-side from the locale. Pixel sizes not verified. |

What the admin does, and where it deliberately differs:

| Rule | Ours |
| ---- | ---- |
| Size / weight floor | **16 px at weight 500** for Arabic body text (Direction A, `brand.md`, the `.sijilna-type-*` `:lang(ar)` column). Carbon's "avoid bold typefaces" is a display-copy caution; 500 is a medium floor and beats 400 at Arabic glyph detail. |
| Line-height | A.5 role line-heights, Arabic column 28/30/etc. over Latin 22 - Arabic needs the leading for its ascenders/descenders; the generic 1.5/1.1 ratios never override a role. |
| Numerals | **Western digits** in tables, money and dates (0 Arabic-Indic digits in the rendered datagrid payload) - matches Wafeq and Zid; phone numbers / addresses / dial codes stay LTR (Carbon's "do not mirror numerical digits"). |
| Letter-spacing | Forbidden on Arabic: `--sijilna-text-caption-ar-tracking` is `normal` and `:lang(ar) .sijilna-type-numeric` forces `letter-spacing: normal` because tracking breaks the joining script. |
| Truncation | `truncate` stays; Arabic words are shorter (Carbon/Twenty), so the recorded column widths truncate less in Arabic than in Latin. |
| Mixed Arabic + Latin in one cell | No `dir="ltr"` spans are added: the bidi algorithm keeps a Latin run or number LTR inside an RTL paragraph, cells right-align (`text-align: start`), and the email/phone/date fields that must read LTR carry their own `dir="ltr"` in the views. |
| Icons | Purely directional glyphs are reflected in RTL (`transform: scaleX(-1)`): `icon-reply`, `icon-reply-all`, `icon-forward` and `icon-right-arrow` from the brand token stylesheet (the tree toggle's inline `<i>` also gets `display: inline-block`; glyphs already paired with `rtl:`/`ltr:` variants are excluded), and the Brand installer override carries the same mirror for its `icon-right-arrow` arrows because that installer page does not link the token stylesheet. Glyphs already shipped as `rtl:`/`ltr:` pairs (pagination arrows, sidebar chevrons) keep their own swap; logos, the clock, media controls and charts are not mirrored (Carbon). |


## Related

- Token values and their source → `docs/design/rebrand-palette-directions.md` section A
- The token stylesheet → `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css`
- The rendered reference → `/sijilna/design/tokens` (admin session required)
- Rebrand scope → [rebrand-boundary.md](rebrand-boundary.md)
- Brand palette and measured pairs → [../operations/brand.md](../operations/brand.md)
