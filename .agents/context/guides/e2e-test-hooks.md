<!-- Context: guides/e2e-test-hooks.md | Priority: high | Version: 1.1 | Updated: 2026-12-26 -->

# E2E test hooks (`data-testid`)

Playwright specs must locate the rebuilt admin UI by a stable hook, never by presentation markup. A view rebuild that renames a utility class breaks every `.locator(".t-...")` in the suite even when the product behaviour is unchanged (crm-e2sj.6). The `packages/Webkul/Admin/tests/e2e-pw` suite uses `data-testid` values as the public test contract.

## Naming convention

- Namespace with dots, lowercase: `<component>.<part>` (for example `datagrid.toolbar.search`, `modal.confirm.submit`, `mail.thread.body`).
- Repeating parts carry a stable suffix: `.<index>` for repeated rows/items, `.<field>` from a control name, `.<action>` from the action index/icon (`datagrid.action.edit`, `datagrid.action.delete`).
- Never localize or translate a testid. It is not visible copy.
- Keep existing contract attributes working: `data-row-id`, `data-section-count`, `data-modal-section-count`, `data-pagination-total`, `data-e2e-shared-table`, `data-command-menu-layer`, `data-sijilna-island`, `data-e2e-add-attribute-option`, `data-e2e-save-attribute-option`, `data-island-config`. They may be read alongside testids but must not be removed.
- Prefer role/label/attribute locators when they describe a real contract (`getByRole("button", { name })`, `input[name="..."]`, `[data-row-id]`). `getByTestId` is for kit components and rebuilt screens whose accessible names are translated.

## Ui kit components (`packages/Sijilna/Ui/resources/js/components`)

Vue components expose an optional `testid` prop. The root receives `data-testid="<testid>"` (or none when the prop is empty), and composite parts derive sibling hooks from it.

| Component | Default root testid | Derived parts |
|---|---|---|
| `UiButton`, `UiTextInput`, `UiSelect`, `UiCheckbox`, `UiTag`, `UiCard`, `UiCombobox`, `UiDatePicker`, `UiField`, `UiRecipientChips`, `UiRelationField`, `UiSearchInput`, `UiTabs` | opt-in (`testid=""`, no attribute unless supplied) | `UiCombobox`: `.control`, `.panel`, `.search`, `.option`; `UiDatePicker`: `.toggle`, `.panel`, `.day`; `UiRecipientChips`: `.input`; `UiRelationField`: `.trigger`, `.search`, `.option`; `UiSearchInput`: `.input`; `UiTabs`: `.tab.<id\|index>` |
| `UiModal` | `modal` | `.backdrop`, `.title`, `.close`, `.body`, `.footer` |
| `UiConfirmModal` | `modal.confirm` | `.cancel`, `.submit` |
| `UiSidePanel` | `side-panel` | `.close` |
| `UiDropdown` | `dropdown` | `.trigger`, `.menu`, `.item` |
| `UiEmptyState` | `empty-state` | `.title`, `.description`, `.actions` |
| `UiDataTable` | `data-table` | `.table`, `.row`, `.empty` |
| `UiWidgetCard` | `widget-card` | `.title` |
| `UiChartCard` | `chart-card` | `.empty` (its `UiEmptyState` and `.title`/`.description`/`.actions`), `.chart-card`, `.chart` |
| `UiChart` | `chart` | `.canvas`, `.table` |
| `UiRowActions` | `row-actions` | `.trigger`, `.menu` |
| `UiSaveBar` | `save-bar` | — |
| `UiDashboardCard` | `dashboard-card` | `.label`, `.value` |
| `UiKbd` | `kbd` | — |

`UiModal`, `UiSidePanel` and `UiConfirmModal` derive hooks from the `testid` value, so a caller passing `testid="datagrid.filters"` gets `datagrid.filters` on the dialog and `datagrid.filters.close`/`.backdrop`/`.footer`. Blade components (`packages/Sijilna/Ui/resources/views/components/*.blade.php`) pass `$attributes` through, so `data-testid` on `<x-sijilna-ui::page-layout>` and `<x-sijilna-ui::island>` reaches the root.

## Composites and rebuilt screens

- `SijilnaRecordTable` + `RecordTable*`: `datagrid` (root), `datagrid.toolbar` (`.left`, `.right`, `.search-box`, `.search`, `.filter`, `.filter-count`), `datagrid.columns.*` (`.panel`, `.item[data-column-index]`, `.label`, toolbar trigger `datagrid.toolbar.columns`), `datagrid.head`, `datagrid.head-cell`, `datagrid.head-label`, `datagrid.sort`, `datagrid.row`, `datagrid.cell`, `datagrid.checkbox-cell`, `datagrid.row-checkbox`, `datagrid.header-checkbox`, `datagrid.actions-cell`, `datagrid.action.<edit|delete|...>`, `datagrid.skeleton`, `datagrid.empty`, `datagrid.empty-state`, `datagrid.pagination` (`.nav`, `.prev`, `.next`, `.range`, `.total`, `.per-page`, `.per-page-menu`, `.per-page-option[data-value]`), `datagrid.chips-bar`, `datagrid.chips`, `datagrid.chip`, `datagrid.chip.remove`, `datagrid.chip.clear`, `datagrid.selection-bar`, `datagrid.mass-actions`, `datagrid.mass-count`, `datagrid.mass-action`, `datagrid.mass-action.delete`, `datagrid.mass-action.menu`, `datagrid.mass-action.option`, `datagrid.mass-clear`, `datagrid.export.trigger`, `datagrid.export.modal`, `datagrid.export.format`, `datagrid.export.submit`, `datagrid.filters` (`.option`, `.apply`, `.clear-all`, `.save`). Legacy `x-admin::datagrid` table rows/actions carry `datagrid.action.edit`/`delete`, `datagrid.mass-action.delete` and `datagrid.select-all`.
- `RecordBoard` / columns / cards: `record-board`, `record-board.column`, `record-board.create`, `record-board.empty`, `record-board.card`, `record-board.card.move-prev`, `record-board.card.move-next`. Kanban toolbar: `board.toolbar.search`, `board.toolbar.filter`, `board.toolbar.columns`, `board.pipeline-trigger`, `board.view.kanban`, `board.view.table`.
- `RecordShowPage` / timeline: `record-show`, `record-show.side`, `record-show.main`, `record-show.title`, `record-show.attributes`, `lead.stages`, `timeline.list`, `timeline.item`, `activity.timeline`.
- `CommandMenu` + islands: `command-menu`, `.tab[data-tab]`, `.list`, `.group`, `.item`, `.explore`, `.empty`, `.empty-text`; inputs `command-menu.desktop.input`, `command-menu.palette.input`.
- Mail: `mail.list`, `mail.toolbar`, `mail.search-box`, `mail.search`, `mail.grid`, `mail.row[data-record-id][data-subject]`, `mail.row-checkbox`, `mail.row.subject`, `mail.head-checkbox`, `mail.empty`, `mail.massbar`, `mail.mass-count`, `mail.mass-action`, `mail.pagination`, `mail.thread`, `mail.thread.list`, `mail.thread.item`, `mail.thread.time`, `mail.thread.body`, `mail.thread.bar`, `mail.thread.reply`, `mail.thread.reply-all`, `mail.thread.forward`, `mail.composer.modal`, `mail.composer`, `mail.composer.reply-to`, `mail.composer.cc`, `mail.composer.cc-toggle`, `mail.composer.bcc`, `mail.composer.bcc-toggle`, `mail.composer.subject`, `mail.composer.reply`, `mail.composer.draft`, `mail.composer.send`, `mail.links`, `mail.links.panel`, `mail.links.person.trigger`, `mail.links.lead.trigger`.
- Shell: `header.logo`, `login.submit`, `page-header`, `page-layout`, `theme-toggle`, `profile-menu` (`.trigger`, `.panel`, `.account`, `.signout`), `flash.message[data-type]`, `notifications.*` (`.bell`, `.count`, `.panel`, `.title`, `.mark-all-read`, `.feed`, `.row`, `.unread-dot`, `.toasts`, `.toast`, `.toast.icon`, `.toast.dismiss`), `quick-add.trigger`, `quick-add.title`, `quick-add.tab.<name>`, `form.toggle.<field>`, `lookup.option`, `date-range.control`, `date-range.preset.<key>`, `dashboard.export`, `dashboard-card`, `users.create`, `settings.card`, `quote-items`, `quote-items.product.<index>` (plus `.trigger`, `.search`, `.option`), `page-header`.

## Island mount contract

`<x-sijilna-ui::island name="<name>">` renders `data-sijilna-island="<name>"` on the host. `mount()` in `packages/Sijilna/Ui/resources/js/ui.js` sets `data-mounted="true"` on the host after `app.mount(host)` succeeds and clears it on failure; every host mounted through `mountAll()` or the late-host observer gets it.

- `data-requires-island="<island-name>"` marks a server-rendered control whose handler the named island binds on mount. `ui.js` disables it at boot until that host is mounted and enables it on mount; it stays disabled if the island never mounts. Render the control `disabled` in Blade as well so a click before the bundle runs is not lost. Example: the mail Compose button carries `data-requires-island="mail-inbox"`.
- Tests wait on the mount state, never a clock: `waitForIsland(page, name)` waits for `[data-sijilna-island="<name>"][data-mounted="true"]`; `waitForAllIslands(page)` waits until every island host on the page is mounted and requires at least one host to exist, so a page that rendered no island fails instead of passing vacuously — the dashboard caller `waitForDashboardReady` relies on that precondition. Both live in `packages/Webkul/Admin/tests/e2e-pw/utils/islands.ts`.
- Converted callers: `pages/MailPage.ts` (`openComposer()`) and `tests/keyboard-audit.spec.ts` (`waitForDashboardReady`, `waitForKanbanBoard`).

## Selector lint

`make e2e-selector-check` runs `node scripts/lint-e2e-selectors.mjs` over `packages/Webkul/Admin/tests/e2e-pw/{tests,pages}`, and scans `visual/` for fixed sleeps too. It fails on new or grown:

- class/tag-class selectors (`div.row.grid`, `.t-datagrid`, `<tag>.<class>`),
- XPath `@class` lookups,
- nth-child / first-child / last-child pseudo selectors,
- child combinators (`>`), `:text-is`/`:text`/`:text-matches`, `:has-text` and `.filter({ hasText })`,
- `getByText` literal/regex locators,
- fixed sleeps: `waitForTimeout(` anywhere under `tests/`, `pages/` or `visual/` (rule `fixed-sleep`). Wait on a real state instead (island mount, element visibility, response), or allowlist with a one-line reason.

`getByRole`, `getByLabel`, `getByPlaceholder`, `getByTestId`, and contract attribute selectors (`[data-row-id]`, `[data-testid=...]`, `input[name=...]`, `[data-sijilna-island=...]`) are allowed. Inputs and labels that are API contracts (field `name`, `id`/`for` where the id is generated deterministically) are allowed; do not encode a random or token-prefixed id.

`scripts/e2e-selector-allowlist.json` is keyed by `(file, rule, selector)` with a count and a reason. It may only shrink: a removed violation must remove its entry, a new selector or an increased count fails. Add a reason only for markup or timing signals the suite cannot own: third-party flatpickr classes, translated message text that is the assertion itself, a listing assertion with no per-row text hook, or a fixed sleep with no positive signal to wait on — branching on a debounced XHR that may answer either found or not found, a negative wait for something that must stay absent, an overlay that may or may not open and its closing transition, the deliberate settle before a pixel-perfect screenshot. Regenerate with `node scripts/lint-e2e-selectors.mjs --write-allowlist` only when you have deliberately removed violations; inspect the diff and keep every remaining reason meaningful.

## Migrating a spec

1. Find the component part and use `getByTestId`/`getByRole` named after it; for translated buttons use `getByRole("button", { name })` only when the name is a stable API contract, otherwise add a testid.
2. For row assertions use `getByTestId("datagrid.row").first()` with `toContainText(...)` rather than `.filter({ hasText })` when the search narrowed the list; for a specific row use a contract attribute such as `[data-subject=...]` or `[data-column-index=...]`.
3. Preserve assertions: migrating a selector must not narrow what the test proves. If no hook can express the assertion, leave it allowlisted with its reason rather than weakening the test.
4. Run `make e2e-selector-check`; then run the affected Playwright spec on a scratch instance.
