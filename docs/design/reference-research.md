# Sijilna admin - design reference research shortlist

<!-- docs/design/reference-research.md - bead crm-cg3c -->

**Status: PROPOSAL. Nothing in this document is a decision, a recommendation or an approval.**
No reference below is chosen, no token is wired, and no code changes. The operator picks one row
combination from section 3 and section 6, and that choice is recorded on bead `crm-cg3c`.

| | |
| --- | --- |
| Date | 2026-12-20 |
| Bead | `crm-cg3c` (child `crm-cg3c.1`, this document) |
| Unblocks | parked epic `crm-7qu` (closed 2026-11-08: "not rebranding until a design reference is chosen") |
| Prior art | `docs/design/rebrand-palette-directions.md` (direction A "Register" chosen on `crm-7qu.1`), token layer preserved on branch `wip/rebrand-token-layer` |
| Scope | A document. No code, no file under `packages/` or `app/`, no token wired into the running UI |

## 0. What this document is

Market research on the websites and CRMs whose design could serve as Sijilna's reference: which
of them are worth opening, what each one is good for, and which constraints it collides with.
Section 3 is the whole answer in one table; the rest is the evidence behind it.

## 1. The constraint every reference must respect

| Constraint | Fact |
| --- | --- |
| Palette | **Locked.** `#0B3C5D` register blue, `#1B6E5A` proof green, `#B07D2B` ochre (never under text), `#FAF7F1` paper, `#12263A` ink, `#5A6472` secondary ink. See `.agents/context/operations/brand.md` |
| What "take the design system and tokens" can mean | **Structure only**: density, type scale, spacing, radius, elevation, component patterns, token naming - mapped onto that palette. It is not a palette swap and never a colour transplant |
| Delivery surface | 207 core view files under `packages/Webkul/Admin/src/Resources/views` carry hardcoded Tailwind classes (`gray-*` alone ~2,700 occurrences). Tokens must resolve through the **existing utility class names**: one additive edit to `packages/Webkul/Admin/tailwind.config.js` plus a token stylesheet from `packages/Sijilna/Brand` |
| Stack | Laravel Blade + Vue 3 islands, Tailwind 3.3, Vite 5. `packages/Webkul/Admin/tailwind.config.js` today carries only `brandColor: var(--brand-color)` and `fontFamily: inter, icomoon`; `darkMode: 'class'` |
| Current CSS | Admin `app.css` is 805 lines with 24 distinct hardcoded hex values, only 5 logical (inline) properties and 4 `rtl` mentions |
| Language | Arabic-first product; the admin is RTL-capable in Blade via `lang/ar`. Arabic body text floor: 16 px at weight 500; secondary text stops at `#5A6472` darkness |
| Weighting | 80% of CRM screens are list/datagrid, record detail, form, empty state, kanban, dashboard. References are judged on those six |

A reference that only works as a colour palette is useless here. A reference that offers
density, scales, token naming and RTL behaviour is directly usable.

## 2. The shortlist

| Reference | Live link | Layer | What to take | Arabic / RTL evidence | Licence | Fit |
| --- | --- | --- | --- | --- | --- | --- |
| **Twenty CRM** | [twenty.com](https://twenty.com/), [storybook](https://storybook.twenty.com/), [repo](https://github.com/twentyhq/twenty) | Product UI | Table density and row rhythm, record side panel, command menu, kanban, dashboard chart grid, the shape of the token file (`packages/twenty-ui/src/theme`) | RTL mirroring shipped in 2.40.0 (Sep 2026), Persian 2.47.0, locale `ar-SA.po` in repo. **Rendered Arabic UI not verified by us** | AGPL-3.0 (patterns and token values only, never code or assets) | Best product-UI fit |
| **IBM Carbon** | [carbondesignsystem.com](https://carbondesignsystem.com/), [RTL guidance](https://www.ibm.com/standards/carbon/guidelines/right-to-left) | Tokens + RTL | Token architecture (`@carbon/themes`), three densities (compact/default/tall), CSS logical properties, documented RTL | RTL guidance page is a first-class standard, not a note | Apache-2.0 | Best token-model fit for our constraint |
| **EspoCRM** | [demo.espocrm.com](https://demo.espocrm.com/), [themes doc](https://www.espocrm.com/features/themes/) | Product UI | Record-detail relationship panels, list filters, print/PDF patterns, keeping a plain stack clean | In-built RTL theme is documented. **Arabic core localization unconfirmed** | GPLv3 | Good secondary product reference |
| **Attio** | [attio.com](https://attio.com/), [public screen library](https://www.saasui.design/application/attio) | Product UI | Table column types, inline edit, filter chips, relation cells, record preview sheet, empty states | LTR only | Commercial (visual reference only) | Best table craft, no RTL signal |
| **Salesforce SLDS 2** | [lightningdesignsystem.com](https://www.lightningdesignsystem.com/) | Tokens + RTL | Global styling hooks (CSS custom properties), W3C DTCG token format with OKLCH aliases, RTL support | RTL supported | Salesforce licence (open docs) | Good, heavier than Carbon |
| **Microsoft Fluent 2** | [fluent2.microsoft.design](https://fluent2.microsoft.design/) | Tokens + RTL + Arabic type | Token set, bidi/RTL guidance, Arabic typography guidance (Dubai font, licence note) | Explicit Arabic typography guidance | MIT (docs) / font licence note | Good Arabic-typography yardstick |
| **Ant Design** | [ant.design](https://ant.design/), [RTL doc](https://ant.design/docs/react/i18n) | Tokens + RTL | Seed -> map -> alias token model; RTL via `ConfigProvider` | RTL documented, heavily used in Arabic admin dashboards | MIT | Tokens only (React) |
| **Vercel Geist** | [introduction](https://vercel.com/geist/introduction), [colors](https://vercel.com/geist/colors) | Tokens | Leanest published spacing/type/color token set | LTR only | MIT packages | Small, clean, no RTL |
| **Zoho CRM Arabic** | [zoho.com/ar/crm](https://www.zoho.com/ar/crm/), [features](https://www.zoho.com/ar/crm/features.html) | Arabic RTL + vocabulary | Arabic RTL field/table behaviour, Arabic module vocabulary (lead/contact/deal/activity) | Fully localized Arabic product surface - the only major CRM with one | Commercial | Vocabulary source only; visual design is dated |
| **Wafeq** | [wafeq.com/ar-eg](https://www.wafeq.com/ar-eg) | Arabic RTL | Arabic dashboard typography (best-in-class), Arabic numeral and date rhythm | Arabic-first accounting SaaS | Commercial | Typography sanity check only |
| **Zid** | [zid.sa/ar](https://zid.sa/ar/) | Arabic RTL | Saudi merchant-dashboard density and Arabic type hierarchy | Arabic-first | Commercial | Typography sanity check only |
| **Salla** | [salla.com](https://salla.com/), [docs.salla.dev](https://docs.salla.dev/) | Arabic RTL + tokens | Documented theme-token surface (`--color-primary`, `--color-primary-dark`) on an Arabic-first platform | Arabic-first | Commercial | Useful precedent for a token surface |
| **Odoo Arabic** | [odoo.com/ar](https://www.odoo.com/ar), [trial](https://www.odoo.com/trial) | Arabic RTL | Real LGPL product with native RTL, list/form/dashboard density in Arabic | Native RTL product | LGPL | Good real-product RTL proof |
| **Linear** | [linear.app](https://linear.app/) | Shell | Density, keyboard-first, command menu | LTR only | Commercial | Shell reference |
| **Stripe** | [stripe.com](https://stripe.com/) | Website | Marketing-site patterns for the public landing page | LTR only | Commercial | Out of admin scope |

Named and rejected: **Pipedrive** (interface not available in Arabic; RTL only inside email/note
composers), **SuiteCRM** ([demo](https://demo.suiteondemand.com/) - legacy UI, restates what we
already have), **the upstream CRM we forked** (the baseline, worthless as a reference).

## 3. Per-reference detail

**Twenty** - open `storybook.twenty.com` first; it is a live component library with no signup, so
the six screen archetypes can be measured (row heights, panel widths, spacing steps) without
touching the product. Then `demo.twenty.com` for the assembled screens. The hosted demo's sign-in
is unreliable: a merged PR removed the README demo login as broken, so **do not promise working
credentials**. The Figma file is published and the theme tokens are readable in
`packages/twenty-ui/src/theme` (colors, space, radius, font) - that directory's shape is the
closest existing model for our token file. Conflict: AGPL means take patterns and numbers, never
code or assets; and its RTL support is a release-note claim we did not see rendered.

**IBM Carbon** - brings what the product references do not: a token schema that survives 207
unchanged view files (name the token for the utility class, do not rename the class), three named
densities, and an RTL guideline that treats logical properties as the default rather than an
addendum. Conflict: the visual language is IBM's, not ours - only the architecture transfers.

**EspoCRM** - the record-detail relationship panel and the list filter row are worth opening on
the demo; the demo auto-logs in (no login form, "no registration - for demonstration purposes
only"). Conflict: GPLv3 and a visually plain product; also its Arabic core localization is
unconfirmed, so it contributes no RTL evidence.

**Attio** - the table craft everyone cites: column types, inline edit, filter chips, relation
cells, record preview sheet, empty states. No public no-signup sandbox (its help centre offers a
demo request), so use the public screen library at `saasui.design`. Conflict: LTR only.

**Zoho CRM Arabic** - open for the Arabic module vocabulary and field/table RTL behaviour, and
cross-check the vocabulary against `.agents/context/guides/arabic-terminology.md`. Conflict: the
visual design is heavy and dated - do not borrow its look.

**Wafeq / Zid / Salla / Odoo** - Arabic-first visual language and RTL excellence. Their product
dashboards sit behind login, so the evidence is marketing UI with product screenshots; Salla
publishes theme CSS variables, which is a useful precedent for a documented token surface. Use
them to sanity-check Arabic type size, weight and line-length decisions, not to copy layout.

**Linear / Stripe** - shell and website respectively; neither touches the admin token layer.

## 4. Sourcing method and verification

Every link in this document was checked on 2026-12-20 with `curl -s -L -o /dev/null -w
'%{http_code}'`. 28 links, all 200. One link (`www.figma.com/file/...`) answers **403 to a
default curl user-agent** and 200 with a browser user-agent - Figma bot protection, not a dead
link; open it in a browser. Signup status is stated honestly per reference above: Twenty
storybook and demo need no account (demo sign-in unreliable), EspoCRM demo auto-logs in with no
registration, Attio has no public sandbox, all vendor marketing pages are open.

Two claims are explicitly **unverified by us**:

| Claim | Source | Status |
| --- | --- | --- |
| Twenty renders Arabic RTL correctly in the running UI | twenty.com release notes (2.40.0, 2.47.0) and `ar-SA.po` in the repo | Not verified - release-note claim only |
| EspoCRM has Arabic core localization | Older forum thread says Arabic is absent; the RTL theme is documented | Unconfirmed |

## 5. Recommended combination

One option, stated with its cost:

| Slot | Pick | Cost |
| --- | --- | --- |
| CRM screen design | **Twenty** (Storybook = measurements, meet the token file shape) | Free, public, no signup |
| Token model + RTL | **IBM Carbon** (token schema, three densities, logical properties) | Free, public, Apache-2.0 |
| Arabic typography check | **Wafeq + Zid** | Free, public marketing pages |

Running cost: **zero** - every link is public and free, no licence fee, no account, no CDN. The
only currency is the reading time to measure the six screen archetypes. Nothing else is
committed: no other reference above is adopted, and no token is named.

## 6. What this document does not do

It makes no decision, writes no code, wires no token, and edits no file under `packages/` or
`app/`. It does not choose a direction - the direction was already chosen on `crm-7qu.1` (A,
"Register") and its token layer sits on `wip/rebrand-token-layer`. The decision this feeds is
recorded on `crm-cg3c`; the token foundation itself stays on `crm-7qu.3`.

## Recorded choice

| Field | Value |
| --- | --- |
| Chosen combination | Twenty CRM (product UI) + IBM Carbon (token model and RTL) + Wafeq/Zid (Arabic typography sanity check) |
| Date | 2026-12-20 |
| Recorded on | bead `crm-cg3c` |
| Next step | `docs/design/design-clone-plan.md` and beads `crm-7qu.11` - `crm-7qu.18` under reopened epic `crm-7qu` |
| Recorded by | operator, via the captain |
