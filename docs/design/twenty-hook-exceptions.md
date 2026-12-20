# Retired `view_render_event` hooks

Blueprint §F.4 defaults to **preserve at the equivalent position**. This table lists every hook a
slice has retired because its rebuilt markup has no equivalent position, with the replacement an
extension should listen to instead. Nothing is dropped silently: a slice gate fires the listed
events and asserts they are absent from the rebuilt view, and keeps the preserved hooks on their
exact original names.

| Slice | Hook | Why there is no equivalent | What an extension should listen to instead |
| --- | --- | --- | --- |
| 2 (`crm-2v0t.5.1`) | `admin.components.datagrid.column_settings.dropdown.before` | The legacy `v-datagrid-column-settings` inline Vue template (a dropdown around the column list) was replaced by the `SijilnaRecordTable` island's `RecordTableColumnSettings` Vue SFC; its dropdown markup is client-rendered and no longer passes through Blade. | `admin.components.datagrid.column_settings.before` / `.after`, which still wrap the rebuilt grid's column-settings host. |
| 2 (`crm-2v0t.5.1`) | `admin.components.datagrid.column_settings.dropdown.after` | Same retirement as above. | `admin.components.datagrid.column_settings.before` / `.after`. |
| 2 (`crm-2v0t.5.1`) | `admin.components.datagrid.column_settings.dropdown.toggle_button.before` | Toggle button is rendered inside `RecordTableColumnSettings.vue`. | `admin.components.datagrid.column_settings.before`. |
| 2 (`crm-2v0t.5.1`) | `admin.components.datagrid.column_settings.dropdown.toggle_button.after` | Toggle button is rendered inside `RecordTableColumnSettings.vue`. | `admin.components.datagrid.column_settings.after`. |
| 2 (`crm-2v0t.5.1`) | `admin.components.datagrid.column_settings.dropdown.content.before` | Dropdown content is rendered inside `RecordTableColumnSettings.vue`. | `admin.components.datagrid.column_settings.before`. |
| 2 (`crm-2v0t.5.1`) | `admin.components.datagrid.column_settings.dropdown.content.after` | Dropdown content is rendered inside `RecordTableColumnSettings.vue`. | `admin.components.datagrid.column_settings.after`. |

The two outer hooks (`admin.components.datagrid.column_settings.before` and `.after`) are preserved:
the rebuilt datagrid composite emits them around the record-table island, and the legacy
`components/datagrid/column-settings.blade.php` partial is kept intact for legacy grids until the old
composite is deleted at the final swap.
