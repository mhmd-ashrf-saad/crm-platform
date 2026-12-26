# Keyboard accessibility audit — admin UI (crm-uk0)

One line: every surface the bead named, checked for keyboard operation on the
Arabic RTL admin, before and after the fixes in this change.

> **How this was checked.** Markup and wiring were inspected surface by surface
> and pinned by `tests/Feature/KeyboardAccessibilityTest.php` (rendered-DOM
> assertions on `/admin/contacts/persons`, the legacy datagrid settings pages
> and the live dropdown templates), the Ui kit dialog primitives' keyboard
> behaviour (dialog semantics, focus trap, Escape, focus return, unique ids)
> runs in Chromium in the axe component gate
> (`packages/Webkul/Admin/tests/e2e-pw/visual/components/dialog-keyboard.spec.ts`),
> the modal/drawer module scripts pass
> `node --check`, the dropdown keyboard contract added by `crm-w9i4` ran in
> Chromium through `packages/Webkul/Admin/tests/e2e-pw/tests/dropdown-keyboard.spec.ts`,
> and the remaining hidden-control contract added by `crm-lts2` ran in Chromium
> through `packages/Webkul/Admin/tests/e2e-pw/tests/keyboard-controls.spec.ts`.
> The broader keyboard-only audit — tab order against the visual RTL layout, the
> served accessibility tree, live trap behaviour outside the dropdown contract
> and the focus-ring checks — ran in Chromium and is recorded in
> [Browser keyboard audit — crm-bo4q](#browser-keyboard-audit--crm-bo4q) below.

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
| Focus order vs visual order in RTL | Tab from top of each audited page | Not measured | Pass — recorded in [Browser keyboard audit — crm-bo4q](#browser-keyboard-audit--crm-bo4q): tab order read visually in RTL (or LTR) from the dashboard, leads table/kanban/detail, persons, quotes, products, settings hub/users/tags, and attributes create |
| Settings index `<xl` card views (the legacy datagrid body copies) | Card action buttons from keyboard | Fail — click-only `<a>` wrappers with no role, tabindex or keyboard handler | Pass (markup) — edit and delete controls in table and card copies are `role="button"` with `tabindex="0"`, Enter/Space handlers and translated labels (`crm-42p8`); the old activities/persons copies no longer exist — those pages render the rebuilt record-table island |

## Remaining failures

The browser audit in the next section fixed no product code. Every finding it
recorded is now fixed by `crm-7722.4`, and its `test.fixme` case is un-pinned:

- `crm-68gj` — KB-01 (fixed by `crm-7722.4`): the shared confirm modal now
  carries `role=dialog`/`alertdialog`, `aria-modal`, a focus trap, Escape close
  and focus return.
- `crm-d05o` — KB-02 (fixed by `crm-7722.4`): closing the product inventory
  assign-location drawer returns focus to the Add Warehouse trigger, or to the
  inventory panel once the last unassigned warehouse is assigned and the
  trigger unmounts.
- `crm-usyf` — KB-03a/KB-03b (fixed by `crm-7722.4`): the product inventory row
  Assign control and the assign-location drawer's location remove control are
  native keyboard buttons with translated names.
- `crm-cm5a` — KB-04 (fixed by `crm-7722.4`): the leads view-switcher anchors
  carry translated accessible names and hide their decorative icons.
- Legacy `crm-lts2` gaps — fixed by `crm-lts2` (merged): the legacy settings
  filter toggle is a native button and the remaining `peer hidden` row
  checkboxes/radios are `peer sr-only` with translated names and paired focus
  rings; browser re-verified in the next section.

## Browser keyboard audit — crm-bo4q

Keyboard-only Chromium pass in an Arabic RTL install (scratch database
`sijilna_e2e_bo4q2`, `http://127.0.0.1:8074`, `E2E_UI_LOCALE=ar`, 1440×900 and the
1024×900 below-`xl` card check). The run used
`packages/Webkul/Admin/tests/e2e-pw/tests/keyboard-audit.spec.ts`, which drives
every interaction with `page.keyboard.press` (plus `page.goto`/viewport setup and
`page.evaluate` for `activeElement`, geometry, roles and computed styles). The
run reported **19 passed, 5 skipped**; the 5 skipped tests were the explicit
`test.fixme` cases for the findings KB-01, KB-02, KB-03a, KB-03b and KB-04
below (the legacy `crm-lts2` gap was fixed and already passed). `crm-7722.4`
fixes those findings and un-pins all five, so the spec now declares 25 cases
with none skipped (it adds a focused last-warehouse focus-return case that
adds each warehouse from the Add Warehouse menu and closes the drawer with
Escape in a single page load, so the final close exercises the inventory-panel
fallback). The branch rerun on scratch database `sijilna_p4_e2e`,
`http://127.0.0.1:8079`, `E2E_UI_LOCALE=ar` reported **25 passed, 0 skipped**;
the confirm dialog consumes Escape so the pending confirm keeps the tags
popover open, the inventory Assign control is reached by Tab from the start of
the document and the drawer location remove control by Shift+Tab after adding
a row (it does not exist until then), the drawer trap steps
through Chromium-focusable scrollable regions, and removing a location row
returns focus to Add more. The existing `crm-w9i4` contract spec
`packages/Webkul/Admin/tests/e2e-pw/tests/dropdown-keyboard.spec.ts` was also
rerun against the same scratch instance with its English locale pin: **5 passed**. The `crm-bo4q` audit itself changed no product code;
its changes were the spec, the seeding helpers it calls, this record and
`CHANGELOG.md`. `crm-7722.4` fixes the findings in product code and records
them in `CHANGELOG.md` and the Recorded core edits table in
`.agents/context/guides/rebrand-boundary.md`.

Focus-ring measurement: `expectVisibleRing` asserts that keyboard focus leaves
`:focus-visible` true with an outline style other than `none` and an outline
width of at least 2px. The dashboard test also asserts the first dark-theme main
stop carries a non-`none` `box-shadow`, and the settings users select-all test
asserts its paired `datagrid.select-all` indicator has an outline style other
than `none`, width at least 2px and a non-`none` `box-shadow`. The suite does not
assert a specific 4px brand ring value, a particular outline colour, or
box-shadow values beyond those two controls.

| Surface / page | Keyboard checks | Result |
| --- | --- | --- |
| Dashboard `/admin/dashboard` | Skip link is the first Tab stop, has a visible ring, Enter focuses `#main-content`; light/dark toggle by Enter persists `html.dark`; main stops read top-to-bottom, right-to-left within a row | **Pass** |
| Leads table `/admin/leads?view_type=table` | RTL reading order across toolbar, header, rows and row actions; grid exposes `role=grid`, ≥8 `columnheader`s with `aria-sort="none"` and native `BUTTON` sort controls; Enter on first sort changes `aria-sort` to `ascending`/`descending`, changes the accessible name and keeps focus on the sort button; header checkbox is reachable | **Pass** — view-switcher link name is KB-04, fixed by `crm-7722.4` |
| Leads kanban `/admin/leads?view_type=kanban` | Board stops read RTL within each stage; empty and populated columns are traversed from the rightmost stage to the leftmost; `board.toolbar.filter`, `board.toolbar.columns` and `board.pipeline-trigger` open with Enter (`aria-expanded="true"`), close with Escape, and return focus with `aria-expanded="false"` | **Pass** |
| Lead detail `/admin/leads/view/{id}` | Side column stops precede main (`record-show.side` then `record-show.main`), side is echoed right-first in RTL, both columns read top-to-bottom/right-to-left; `LeadTagsIsland` Enter opens `#lead-tags-popover` (`role=dialog`), Tab reaches the search input, Escape removes the popover and returns focus to the `aria-controls="lead-tags-popover"` toggle; with one tag attached, Shift+Tab reaches the chip remove button, Enter opens the confirm and Escape leaves the popover open while the confirm is pending (confirm guard) | **Pass** — confirm itself is KB-01, fixed by `crm-7722.4` |
| Contacts persons `/admin/contacts/persons` | Skip link, reading order across create link, toolbar, grid header, rows and row actions | **Pass** |
| Quotes `/admin/quotes` | Reading order across the 10-column grid while its horizontal scroller auto-scrolls for off-screen columns (layout coordinates compensate ancestor `scrollLeft` in RTL) | **Pass** |
| Products listing `/admin/products` | Reading order across create, toolbar, grid header, rows and row actions | **Pass** |
| Product detail `/admin/products/view/{id}` | Side panel stops read before main; activity tabs are a roving single Tab stop, RTL `ArrowLeft` advances and `ArrowRight` reverses; four forward arrows expose the Inventory panel; Tab to Add Warehouse, Enter opens the warehouse menu on a `menuitem`, Enter selects it and opens the drawer; the drawer traps Tab inside its `role=dialog aria-modal=true` panel and Escape closes it | **Pass** — drawer focus return and the inventory row/location controls (KB-02, KB-03a/b) are fixed by `crm-7722.4` |
| Product tags dropdown (`crm-w9i4` re-check) | Enter and Space toggle the outer `aria-haspopup=dialog` toggle once (panel stays visible, `aria-expanded=true`, search input receives focus); Tab reaches `tags.color-trigger`; Enter opens its `role=menu`, first `menuitem` focused, ArrowDown moves to a different menuitem while staying in the menu, Escape closes only the colour menu and returns focus to the colour trigger with the outer panel still open; Escape closes the outer dialog and returns to the toggle; Space reopens it | **Pass** |
| Settings hub `/admin/settings/settings` | All 20 `settings.card` links read row-by-row in visual RTL order | **Pass** |
| Settings users `/admin/settings/users` | Legacy grid exposes `role=grid`, columnheaders with `aria-sort="none"` and native `BUTTON` sort controls; toolbar, header, rows and actions read RTL; the header select-all is a focusable `peer sr-only` input and its paired `datagrid.select-all` indicator receives a visible 2px outline + `box-shadow`; the toolbar filter toggle and row checkbox are Tab-reachable | **Pass** — legacy `crm-lts2` controls fixed and re-verified |
| Settings tags `/admin/settings/tags` | Desktop: first main `BUTTON` (Create Tag) opens a `role=dialog aria-modal=true` modal; 8 Tabs stay inside the panel; Escape closes it and returns focus to the same Create Tag button. At 1024×900: visible card edit/delete actions are `A[role=button][tabindex=0]` with aria labels; Enter on edit opens the modal, Escape closes and returns focus to that card edit action, next Tab reaches the card delete action and Enter opens the confirm | **Pass** — delete confirm is KB-01, fixed by `crm-7722.4` |
| Settings attributes create `/admin/settings/attributes/create` | After the three breadcrumb links, main Tab order is Save (`BUTTON`), name, quick_add, code, type, entity_type, is_required, is_unique; right/start card (name→quick_add) is visited before left/end card (code→type→entity_type→is_required→is_unique), each top-to-bottom; Save, name and type expose visible 2px focus outlines | **Pass** |

### Findings (recorded by this audit, fixed by `crm-7722.4`)

- **KB-01 — confirm modal has no dialog contract, focus trap, Escape, or focus
  return.** **Fixed by `crm-7722.4`** (`components/modal/confirm.blade.php`).
  Repro on `/admin/settings/users` (RTL or any locale): press Tab to
  the skip link, Enter, Tab to the first `datagrid.action.delete` row control,
  press Enter. Actual: the visible confirm overlay has zero `role=dialog` /
  `role=alertdialog` elements, focus stays on the delete control behind the
  overlay, Tab moves to the page skip link before reaching the modal buttons,
  and Escape leaves the confirm visible. Expected: `role=dialog` (or
  `alertdialog`) with `aria-modal="true"`, focus enters and is trapped in the
  panel, Escape closes it and returns focus to the invoking delete control. The
  same component opens from the tags card delete flow, product/datagrid row
  actions, `LeadTagsIsland` detach, `RecordTimelineIsland`, mail and other
  `open-confirm-modal` emitters. Source:
  `packages/Webkul/Admin/src/Resources/views/components/modal/confirm.blade.php`
  (template has no role/aria-modal/tabindex/keydown and the component only
  toggles `isOpen`/body overflow in `open`, `agree`, `disagree`). Test:
  `finding KB-01`.
- **KB-02 — product inventory drawer loses focus on Escape.** **Fixed by
  `crm-7722.4`** (`products/view/inventory.blade.php` passes the always-mounted
  inventory panel as the fallback opener when the Add Warehouse trigger
  unmounts). Repro on `/admin/products/view/{id}`: skip Enter, Tab to the
  activity tablist, four
  RTL `ArrowLeft` presses to Inventory, Tab to Add Warehouse, Enter to open the
  menu, Enter on the warehouse `menuitem`; the `assignLocationDrawer` opens
  with focus on its Save button and traps Tab correctly. Press Escape. Actual:
  focus lands on `document.body`; expected: focus returns to the Add Warehouse
  trigger that opened the flow. Cause in
  `packages/Webkul/Admin/src/Resources/views/products/view/inventory.blade.php`:
  `addWarehouse()` calls `selectWarehouse()` (a `setTimeout(0)` open) and then
  opens the drawer again; the invoking dropdown item is removed from the DOM,
  so `v-drawer`'s saved `returnFocusTo` is detached. Test: `finding KB-02` and
  the last-unassigned-warehouse case below it.
- **KB-03a — product inventory row Assign control is mouse-only.** **Fixed by
  `crm-7722.4`** (native keyboard button). Repro on
  `/admin/products/view/{id}` after adding a warehouse from the Add Warehouse
  menu and closing the drawer: the row's Assign action is a plain `<div
  @click="selectWarehouse(warehouse)" class="cursor-pointer text-brandColor">`
  with no `role`, `tabindex` or key handler; Tab from the active inventory tab
  never reaches it. Expected: a focusable button/menuitem-equivalent named
  Assign, activated by Enter/Space. Source: `products/view/inventory.blade.php`
  inventory table body. Test: `finding KB-03a`.
- **KB-03b — product inventory location remove control is mouse-only.** **Fixed
  by `crm-7722.4`** (native keyboard button with a translated name). Repro
  inside the assign-location drawer: Tab to Add more, Enter to add a location
  row; the row's remove control is `<i @click="remove" class="icon-delete
  cursor-pointer text-2xl">` with `tabIndex -1`, no role and no key handler.
  Expected: keyboard-focusable remove control with an accessible name, Enter/
  Space activation. Source: `products/view/inventory.blade.php`
  `v-warehouse-location-inventory-item-template`. Test: `finding KB-03b`.
- **KB-04 — leads view switcher link has no accessible name.** **Fixed by
  `crm-7722.4`** (translated `aria-label` on both anchors). Repro on
  `/admin/leads?view_type=table`: skip Enter, Tab 9 times in main (dashboard
  breadcrumb, Export, Create Lead, search, Filter, Columns, per-page,
  pipeline, then the view-switch link) — focus lands on an anchor whose `href`
  ends `/admin/leads` and whose only child is `<span class="icon-kanban p-2
  text-2xl"></span>`; there is no text, `aria-label`, `title` or image alt.
  Actual accessible name: empty. Expected non-empty name for the alternate
  view (and likewise the `icon-list` anchor on the kanban branch). Source:
  `packages/Webkul/Admin/src/Resources/views/leads/index/view-switcher.blade.php`
  lines 71–88. Test: `finding KB-04`.
- **Legacy `crm-lts2` gap — fixed by merged `crm-lts2`, browser re-verified.** On
  `/admin/settings/users` the legacy toolbar filter toggle and custom-body row
  selection checkbox are now reachable by Tab: the filter toggle is a native
  button and the row checkbox is `peer sr-only` with its translated label and
  paired ring. Test: the active settings-users reachability case.
