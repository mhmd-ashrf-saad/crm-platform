# Keyboard accessibility audit — admin UI (crm-uk0)

One line: every surface the bead named, checked for keyboard operation on the
Arabic RTL admin, before and after the fixes in this change.

> **How this was checked.** Markup and wiring were inspected surface by surface
> and pinned by `tests/Feature/KeyboardAccessibilityTest.php` (rendered-page
> assertions on `/admin/contacts/persons` and the legacy datagrid settings
> pages, plus blade-contract assertions), and the modal/drawer module scripts
> pass `node --check`. **No browser executed a keyboard-only pass in this
> change** — tab order against the visual RTL layout, the served accessibility
> tree and live trap behaviour are recorded as not run below and filed as
> crm-bo4q, rather than claimed from the markup.

| Surface | Check | Before | After |
| --- | --- | --- | --- |
| Admin layout (core + Brand override) | Skip link reaches main region | Fail — no skip link, no `id` on the content region | Pass — first tab stop is a skip-to-content link (visible on focus) to `<main id="main-content" tabindex="-1">` in both layout copies |
| Admin layout | Focus visibility (light + dark) | Fail — no `:focus-visible` ring declared | Pass — doubled ring (white inner, `--brand-color` outer) so the dark brand blue still reads on the dark theme |
| Modal (`components/modal`) | Trap, Escape, focus return | Fail — no trap, no Escape handler, closing returned focus nowhere | Pass (wiring) — panel is `role="dialog" aria-modal="true"`, Tab wraps inside, Escape closes, focus returns to the trigger; close icon is a focusable button with a translated label |
| Drawer (`components/drawer`) | Trap, Escape, focus return | Fail — same as modal | Pass (wiring) — same treatment as the modal |
| Inline email/phone controls | Keyboard operation | Fail — the display span carried no handler and the edit/delete icons were click-only | Pass — edit and delete icons are focusable buttons (Enter/Space) with translated labels; the pencil is revealed on `focus-within`, not only on hover |
| Datagrid sortable headers | Keyboard toggle, announced direction, grid semantics | Fail — click-only `div`, direction shown only as an icon, header cells were plain divs | Pass — the legacy table is `role="grid"`, header cells are `role="columnheader"` with `aria-sort` (`none`/`ascending`/`descending`), and sortable labels sit in native `<button type="button">` controls (`crm-42p8`) |
| Legacy datagrid body rows and cells | Grid row/cell semantics | Fail — plain divs with no row or cell roles | Pass (markup) — desktop rows are `role="row"` with `role="gridcell"` cells, mobile cards are rows with gridcell wrappers, and the rebuilt Vue record table already carries `role="grid"`/`row`/`columnheader`/`gridcell` with bound `aria-sort` |
| Datagrid select-all + per-row checkboxes | Keyboard toggle | Fail — `peer hidden` is `display:none`, unreachable by Tab | Pass — `peer sr-only` (focusable) with a visible ring on the paired icon via the layout CSS |
| Datagrid column-settings | Toggle and options | Fail — icon `div` toggle was click-only; option checkboxes `display:none` | Pass — toggle is a focusable button activating through the dropdown wrapper; checkboxes focusable as above |
| Datagrid per-page selector | Keyboard operation | Partial — toggle was a real `<button>`, menu items were click-only `li`s | Pass — menu items are focusable `menuitem`s activated by Enter/Space |
| Datagrid pagination prev/next | Keyboard operation | Fail — click-only `div`s with no accessible name | Pass — focusable buttons with translated previous/next labels |
| Datagrid row actions (table + `<xl` card) | Keyboard operation, accessible name | Fail — click-only spans; icon actions had no accessible name | Pass — focusable buttons with `aria-label` from the action title (element and classes unchanged, so e2e locators keep matching) |
| Mobile sort dropdown items | Keyboard operation | Fail — click-only items | Pass — same `menuitem` treatment as per-page |
| Datagrid toolbar filter + mass-action controls | Keyboard operation | Fail — many click-only controls | **Fail — filed as crm-lts2** (not fixed here) |
| Remaining `peer hidden` checkboxes/radios (activities, persons page copies, mail, settings indexes, tree) | Keyboard toggle | Fail — same `display:none` pattern | **Fail — filed as crm-lts2** |
| Generic dropdown toggle/menu semantics | `aria-expanded`, menu keyboard model | Fail outside the datagrid sites fixed above | **Fail — filed as crm-w9i4** |
| Focus order vs visual order in RTL | Tab from top of each audited page | Not measured | **Not run — filed as crm-bo4q** (needs a browser pass; the skip link removes the sidebar walk regardless) |
| Settings index `<xl` card views (the legacy datagrid body copies) | Card action buttons from keyboard | Fail — click-only `<a>` wrappers with no role, tabindex or keyboard handler | Pass (markup) — edit and delete controls in table and card copies are `role="button"` with `tabindex="0"`, Enter/Space handlers and translated labels (`crm-42p8`); the old activities/persons copies no longer exist — those pages render the rebuilt record-table island |

## Remaining failures

- crm-lts2 — remaining hidden peer checkboxes and toolbar click-only controls.
- crm-w9i4 — dropdown menu items and non-button toggles.
- crm-bo4q — browser keyboard audit (tab order in RTL, live trap/Escape,
  focus-ring visibility in both themes, and accessibility-tree confirmation of
  the added grid semantics; `crm-42p8` fixed the markup and Pest assertions).
