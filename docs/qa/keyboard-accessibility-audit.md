# Keyboard accessibility audit — admin UI (crm-uk0)

One line: every surface the bead named, checked for keyboard operation on the
Arabic RTL admin, before and after the fixes in this change.

> **How this was checked.** Markup and wiring were inspected surface by surface
> and pinned by `tests/Feature/KeyboardAccessibilityTest.php` (rendered-DOM
> assertions on `/admin/contacts/persons`, the legacy datagrid settings pages
> and the live dropdown templates), the modal/drawer module scripts pass
> `node --check`, the dropdown keyboard contract added by `crm-w9i4` ran in
> Chromium through `packages/Webkul/Admin/tests/e2e-pw/tests/dropdown-keyboard.spec.ts`,
> and the remaining hidden-control contract added by `crm-lts2` ran in Chromium
> through `packages/Webkul/Admin/tests/e2e-pw/tests/keyboard-controls.spec.ts`.
> The broader keyboard-only audit — tab order against the visual RTL layout, the
> served accessibility tree, and live trap behaviour outside the dropdown
> contract — did not run here and remains filed as `crm-bo4q`, rather than
> claimed from the markup.

| Surface | Check | Before | After |
| --- | --- | --- | --- |
| Admin layout (core + Brand override) | Skip link reaches main region | Fail — no skip link, no `id` on the content region | Pass — first tab stop is a skip-to-content link (visible on focus) to `<main id="main-content" tabindex="-1">` in both layout copies |
| Admin layout | Focus visibility (light + dark) | Fail — no `:focus-visible` ring declared | Pass — doubled ring (white inner, `--brand-color` outer) so the dark brand blue still reads on the dark theme |
| Modal (`components/modal`) | Trap, Escape, focus return | Fail — no trap, no Escape handler, closing returned focus nowhere | Pass (wiring) — panel is `role="dialog" aria-modal="true"`, Tab wraps inside, Escape closes, focus returns to the trigger; close icon is a focusable button with a translated label |
| Drawer (`components/drawer`) | Trap, Escape, focus return | Fail — same as modal | Pass (wiring) — same treatment as the modal |
| Inline email/phone controls | Keyboard operation | Fail — the display span carried no handler and the edit/delete icons were click-only | Pass — edit and delete icons are focusable buttons (Enter/Space) with translated labels; the pencil is revealed on `focus-within`, not only on hover |
| Datagrid sortable headers | Keyboard toggle, announced direction, grid semantics | Fail — click-only `div`, direction shown only as an icon, header cells were plain divs | Pass — the legacy table is `role="grid"`, header cells are `role="columnheader"` with `aria-sort` (`none`/`ascending`/`descending`), and sortable labels sit in native `<button type="button">` controls (`crm-42p8`) |
| Legacy datagrid body rows and cells | Grid row/cell semantics | Fail — plain divs with no row or cell roles | Pass (markup) — desktop rows are `role="row"` with `role="gridcell"` cells, mobile cards are rows with gridcell wrappers, and the rebuilt Vue record table already carries `role="grid"`/`row`/`columnheader`/`gridcell` with bound `aria-sort` |
| Datagrid select-all + per-row checkboxes | Keyboard toggle | Fail — `peer hidden` is `display:none`, unreachable by Tab | Pass — the shared header/body and settings body copies are `peer sr-only` (focusable) with translated `aria-label`s and the ring on the paired visible indicator via `input.peer:focus-visible+span` (`crm-42p8`, `crm-lts2`) |
| Datagrid column-settings | Toggle and options | Fail — icon `div` toggle was click-only; option checkboxes `display:none` | Pass — toggle is a focusable button activating through the dropdown wrapper; checkboxes focusable as above |
| Datagrid per-page selector | Keyboard operation | Partial — toggle was a real `<button>`, menu items were click-only `li`s | Pass — menu items are focusable `menuitem`s activated by Enter/Space through the shared `currentTarget.click()` default; selecting reloads the grid, so focus return to the toggle is not guaranteed once the reload swaps the table |
| Datagrid pagination prev/next | Keyboard operation | Fail — click-only `div`s with no accessible name | Pass — focusable buttons with translated previous/next labels |
| Datagrid row actions (table + `<xl` card) | Keyboard operation, accessible name | Fail — click-only spans; icon actions had no accessible name | Pass — focusable buttons with `aria-label` from the action title (element and classes unchanged, so e2e locators keep matching) |
| Mobile sort dropdown items | Keyboard operation | Fail — click-only items | Pass — same `menuitem` treatment as per-page, with the same reload caveat for restored focus |
| Datagrid toolbar filter + mass-action controls | Keyboard operation | Fail — many click-only controls | Pass — filter trigger, clear-all, back, saved-filter apply/delete, remove-value and quick-filter controls are native buttons with translated names; the mass-action clear icon is a native button with a translated label; the searchable dropdown options keep `menuitem` roles with Enter/Space activation (`crm-lts2`) |
| Hidden peer checkboxes/radios (activities, settings indexes, web-forms, kanban card settings, tree) | Keyboard toggle | Fail — same `display:none` pattern | Pass — all remaining `peer hidden` inputs are `peer sr-only` with accessible names where the control has no visible label text; the rebuilt persons and mail islands already used keyboard-operable Ui controls (`crm-lts2`) |
| Generic dropdown toggle/menu semantics | `aria-expanded`, menu keyboard model | Fail outside the datagrid sites fixed above | Pass — shared dropdown toggle carries `aria-haspopup` (`menu` when the dropdown has a `<x-slot:menu>`, `dialog` for content popovers), `aria-expanded` and `aria-controls` (on the toggle control or the wrapper when the slot has no real control); real-button toggles do not double-toggle, Escape closes and returns focus, ArrowDown/ArrowUp move focus across focusable items while nested dropdowns only suppress bubbling arrow/Tab events while open, Tab closes a menu and returns focus to the toggle while content/dialog popovers leave Tab alone (no trap, no close), menu items are focusable `menuitem`s activated by Enter/Space (restoring focus to the toggle after keyboard activation), content popovers are `role="dialog"` labelled by their toggle, tags search is a `listbox` of `option`s and refocuses its search input after an option clears the results, the `input.peer:focus-visible+label` ring covers paired labels, and the remaining non-button toggles use real buttons; the Ui `LeadTagsIsland` (including a document-level Escape listener while open) and `LeadsKanbanIsland` close on Escape and return focus to their trigger. Behaviour is proven in Chromium by `packages/Webkul/Admin/tests/e2e-pw/tests/dropdown-keyboard.spec.ts` (`crm-w9i4`); `tests/Feature/KeyboardAccessibilityTest.php` pins the rendered-DOM wiring |
| Focus order vs visual order in RTL | Tab from top of each audited page | Not measured | **Not run — filed as crm-bo4q** (needs a browser pass; the skip link removes the sidebar walk regardless) |
| Settings index `<xl` card views (the legacy datagrid body copies) | Card action buttons from keyboard | Fail — click-only `<a>` wrappers with no role, tabindex or keyboard handler | Pass (markup) — edit and delete controls in table and card copies are `role="button"` with `tabindex="0"`, Enter/Space handlers and translated labels (`crm-42p8`); the old activities/persons copies no longer exist — those pages render the rebuilt record-table island |

## Remaining failures

- crm-bo4q — broader browser keyboard audit (tab order in RTL, live trap/Escape
  outside the dropdown contract, focus-ring visibility in both themes, and
  accessibility-tree confirmation of the added grid semantics; `crm-42p8` fixed
  the markup and Pest assertions, `crm-w9i4` ran the dropdown contract and
  `crm-lts2` ran the hidden-control contract in Chromium).
