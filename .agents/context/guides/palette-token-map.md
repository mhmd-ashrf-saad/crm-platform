<!-- Context: guides/palette-token-map.md | Priority: high | Version: 1.0 | Updated: 2026-11-08 -->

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

## Related

- Token values and their source → `docs/design/rebrand-palette-directions.md` section A
- The token stylesheet → `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css`
- The rendered reference → `/sijilna/design/tokens` (admin session required)
- Rebrand scope → [rebrand-boundary.md](rebrand-boundary.md)
- Brand palette and measured pairs → [../operations/brand.md](../operations/brand.md)
