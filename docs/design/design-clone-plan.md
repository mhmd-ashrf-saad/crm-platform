# Sijilna admin - design clone plan

<!-- docs/design/design-clone-plan.md - bead crm-7qu.10 -->

**Status: PLAN. No slice has started and no code is written.**
The reference combination is chosen and recorded; this document says how the clone lands on the
Sijilna admin in eight gated slices, one bead each under epic `crm-7qu`.

| | |
| --- | --- |
| Date | 2026-12-20 |
| Bead | `crm-7qu.10` (this document) |
| Epic | `crm-7qu` (reopened: "not rebranding until a design reference is chosen") |
| Reference choice | Twenty CRM (CRM screen design) + IBM Carbon (token model and RTL) + Wafeq/Zid (Arabic typography sanity check) |
| Palette | Direction A "Register" (`docs/design/rebrand-palette-directions.md`), chosen on `crm-7qu.1` |
| Token layer | Branch `wip/rebrand-token-layer` (3 commits: `a5bb7cad5`, `e1630328f`, `afc6f211e`), not on `main` yet |
| Scope | Documentation only. No file under `packages/` or `app/`, no asset, no build, no test, no migration |

## 1. What this is and what it does not do

This is the build order for cloning the chosen references onto the admin. It names each slice, its
bead, what "done" means and what blocks it, so no slice is judged on prose.

It does not write code, wire a token, touch `packages/`, `app/`, `resources/` or any asset. It does
not re-open the palette or the reference choice: both are recorded (`crm-7qu.1`, `crm-cg3c`).

## 2. The references we clone and the one rule

| Slot | Reference | What transfers | Licence | What is never taken |
| --- | --- | --- | --- | --- |
| CRM screen design | **Twenty CRM** | Table density and row rhythm, record side panel, command menu, kanban, dashboard chart grid, the token-file shape (`packages/twenty-ui/src/theme`) | AGPL-3.0 | Code, assets, and its colour palette |
| Token model + RTL | **IBM Carbon** | Global / alias / component token tiers, three densities (compact / default / tall), CSS logical properties, documented RTL | Apache-2.0 | The IBM visual language |
| Arabic typography check | **Wafeq + Zid** | Arabic type size, weight, line-length sanity check | Commercial (visual reference only) | Layout, colour, copy |

**The one rule: Direction A wins wherever a value exists.** Rows 52 / 38 px, radii (control 6 md,
card 8 lg, chip 6 md), the A.5 type scale, the A.3 semantic triples, the 16 px / weight 500 Arabic
body floor and the `#5A6472` secondary-ink ceiling are decisions, not defaults. A reference fills
silence; it never overwrites a recorded decision. Measured groups that Direction A does not define
(spacing, motion, icons, z-index, modal steps, tag tokens, blur) are where the references speak.

## 3. The starting point on `wip/rebrand-token-layer`

The token layer built in `crm-7qu.3` survives on the branch and is preserved, not rebuilt:

| File / set | Contribution |
| --- | --- |
| `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css` (395 lines) | The token stylesheet: light values, a `.dark` block restating every token whose meaning changes, channel-form colour tokens |
| `packages/Webkul/Admin/tailwind.config.js` (+259) | The additive one-file edit: maps the existing palette utility names onto the tokens |
| `app/Providers/BrandingServiceProvider.php` (+82) | Serves the token stylesheet on the `sijilna.tokens` route (not compiled by Vite) |
| Two brand layouts (+12 each) | Link the token stylesheet |
| `design/tokens.blade.php` (890) | The rendered token reference page, light and computed dark side by side |
| `.agents/context/guides/palette-token-map.md` (160) | 70 family-shade pairs, 69 mapped, `gray-80` justified exception |
| `CHANGELOG.md`, `public/admin/build/**`, 60 visual baselines | Assets rebuilt and baselines refreshed in the same commits |

Token groups present today: text 61, density 16, semantic 48, primary/neutral 22, action 11,
border 8, surface 6, elevation 6, disabled 6, radius 5, row 4, on-* 4, link 4, header 4, font 3,
table 2, focus 2. Files on the branch: 9 non-binary files, 1812 insertions, plus the rebuilt
`public/admin/build` assets and refreshed Playwright baselines.

Delivery facts the slices inherit: 207 core view files under
`packages/Webkul/Admin/src/Resources/views` carry hardcoded Tailwind classes (~2,700 `gray-*`
occurrences); tokens must resolve through the **existing class names**, via one additive edit to
`tailwind.config.js` plus the `sijilna.tokens` stylesheet. Tailwind 3.3, Vite 5,
`darkMode: 'class'`; `tailwind.config.js` today carries only `brandColor: var(--brand-color)` and
`fontFamily: inter, icomoon`.

## 4. The gap: what the references fill

| Token group | Exists today? | Source that fills it | Slice |
| --- | --- | --- | --- |
| Spacing scale | No | Twenty `--t-spacing-multiplicator: 4`, `--t-spacing-0..26` (4 px steps to 104 px) | `crm-7qu.12` |
| Motion / duration | No | Twenty `--t-animation-duration-instant/fast/normal/slow: 0.075 / 0.15 / 0.3 / 1.5` | `crm-7qu.12` |
| Icon sizes and strokes | No | Twenty `--t-icon-size-sm/md/lg/xl: 14 / 16 / 20 / 24`; `stroke-sm/md/lg: 1.6 / 2 / 2.5` | `crm-7qu.12` |
| Z-index ladder | No | Carbon layering tiers, Twenty modal/popover stacking | `crm-7qu.12` |
| Modal size steps | No | Twenty `sm / compact / md: 300 / 360 / 400 px`, `lg: 53%`, `xl: 1200 x 800 px` | `crm-7qu.12` |
| Tag tokens | No | Twenty tag group (60 tokens), mapped onto Direction A semantic triples | `crm-7qu.12` |
| Blur tiers | No | Twenty blur tiers (6 / 12 / 20 px) | `crm-7qu.12` |
| Table cell and checkbox geometry | Partial (table 2 tokens) | Twenty `--t-table-horizontal-cell-padding: 8px`, `-margin: 8px`, `--t-table-checkbox-column-width: 32px` | `crm-7qu.12` |
| Text line-heights | Partial (font 3) | Twenty `--t-text-line-height-lg: 1.5`, `-md: 1.1`; Direction A's 16 px Arabic floor wins | `crm-7qu.12` |
| Elevation tiers | Partial (elevation 6, surface 6) | Twenty tiers (light / sidebar / bottom-panel / strong / super-heavy); Direction A's three shadows at 4-10% navy win where they exist | `crm-7qu.12` |
| Token tiers (global / alias / component) | No (flat prefixed groups) | Carbon token architecture | `crm-7qu.12` |
| Third density level | Partial (row 4, density 16: 52 / 38 px) | Carbon compact / default / tall; Direction A's 52 / 38 px win | `crm-7qu.12` |
| Logical properties and RTL | Thin: `app.css` (805 lines) has 24 hardcoded hex values, 5 logical declarations, 4 `rtl` mentions | Carbon RTL standard: inline-start / inline-end, never left / right | `crm-7qu.16` |
| Per-client white-label override | No | Sijilna brand layer over the token layer (Salla's documented token surface as precedent) | `crm-7qu.17` |

## 5. The slices

| Bead | Slice | Done means | Blocked by |
| --- | --- | --- | --- |
| `crm-7qu.10` | This plan | This file merged with the recorded choice in `reference-research.md` | - |
| `crm-7qu.11` | 1 - Restore the token layer | Cherry-pick `a5bb7cad5`, `e1630328f`, `afc6f211e`; rebuild Admin Vite assets; refresh the Playwright baselines in the same commit; the `sijilna.tokens` page renders in both modes | - |
| `crm-7qu.12` | 2 - Fill the token gaps | Section 4's missing groups defined (spacing, motion, icons, z-index, modal steps, tag, blur, table geometry, tiers), no recorded Direction A value overwritten | `crm-7qu.11` |
| `crm-7qu.13` | 3 - Surface restyle | Shell, canvas, cards, header, sidebar and auth screens styled from the token layer | `crm-7qu.12` |
| `crm-7qu.14` | 4 - Component restyle | The six CRM archetypes (datagrid, record detail, form, empty state, kanban, dashboard - 80% of screens) follow Twenty's patterns | `crm-7qu.13` |
| `crm-7qu.15` | 5 - Dark-mode parity audit | Every token audited in dark; no token left with a light-only meaning | `crm-7qu.14` |
| `crm-7qu.16` | 6 - Arabic RTL, one pass | Carbon RTL rules applied, logical properties replace physical ones, Wafeq/Zid typography check recorded | `crm-7qu.14` |
| `crm-7qu.17` | 7 - Per-client white-label override | One client's palette applied through the token layer without touching a view | `crm-7qu.12` |
| `crm-7qu.18` | 8 - Docs and guardrails | Design-system docs grown from the tokens; a guard refuses a new hardcoded hex outside the token layer | `crm-7qu.16` |

## 6. Gate every slice carries

| Check | Requirement |
| --- | --- |
| Build | Green per touched unit: report the command, its summary line and its exit code |
| Suite | `make test` green (Pest against `sijilna_test`) |
| E2E | Playwright in `packages/Webkul/Admin/tests/e2e-pw` green (CI runs it in 15 shards) |
| Live | A live check on `http://127.0.0.1:8000` |
| Visual | Before / after screenshots at 360, 768 and 1440 px in **both** light and dark |
| Constraint | No core view rewrite; tokens resolve through existing utility classes; never weaken or skip a test to reach green |

## 7. Serialization rule

One working tree. Parallel writers run only in isolated worktrees
(`spawn_crewmate({branch})`), and `npm run build`, `php artisan migrate`, `pint` and the
visual-regression baseline refresh never run in two lanes at once. Slice 1's asset rebuild and
baseline refresh must land in the same commit or the VR gate reports build noise as design change.

## 8. Risks and what we accept

| Risk | What we accept |
| --- | --- |
| Twenty is AGPL-3.0 | Patterns and token values only; never Twenty code or assets. Its colour values are not copied - the palette is locked |
| Wafeq and Zid are commercial | Visual typography check only, no layout, colour or copy taken |
| Twenty's rendered Arabic RTL is unverified | A release-note claim only (2.40.0, 2.47.0) plus `ar-SA.po` in the repo; the Arabic pass is judged on our own RTL harness in `crm-7qu.16` |
| EspoCRM's Arabic localization is unconfirmed | It contributes no RTL evidence |
| The restore cherry-pick drags assets and baselines | The commit carries `public/admin/build/**` and the refreshed baselines together; splitting them makes the VR gate read noise as change |

## 9. What this plan does not decide

Nothing about copy, content or translation. Nothing about the public landing page or the web form
package (built by its own Tailwind config). It does not re-open the palette, the reference choice or
the direction, and it does not schedule work past ensuring each slice has a bead.
