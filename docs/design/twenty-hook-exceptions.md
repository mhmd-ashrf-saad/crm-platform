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
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.before` | The lead record view's quote table was an inline `v-lead-quotes` Vue template; it is now the `lead-quotes` island, whose table is client-rendered from island config. | `admin.leads.view.quotes.before` / `.after`, which still wrap the rebuilt quotes host on the lead view. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.after` | Same retirement as above. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_head.before` | Table head is rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_head.after` | Table head is rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.before` | Table body is rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.after` | Table body is rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.dropdown.before` | The per-row action menu is `UiRowActions` inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.dropdown.after` | The per-row action menu is `UiRowActions` inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.quote.mail.before` | Row action item rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.quote.mail.after` | Row action item rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.quote.edit.before` | Row action item rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.quote.edit.after` | Row action item rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.quote.download.before` | Row action item rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.quote.download.after` | Row action item rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.quote.delete.before` | Row action item rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.table_body.quote.delete.after` | Row action item rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.add_more.before` | The add-quote control is rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |
| 6 (`crm-2v0t.4.2`) | `admin.leads.view.quotes.table.add_more.after` | The add-quote control is rendered inside `LeadQuotesIsland.vue`. | `admin.leads.view.quotes.before` / `.after`. |

The two outer hooks (`admin.components.datagrid.column_settings.before` and `.after`) are preserved:
the rebuilt datagrid composite emits them around the record-table island, and the legacy
`components/datagrid/column-settings.blade.php` partial is kept intact for legacy grids until the old
composite is deleted at the final swap.

The two outer hooks on that file are preserved: `admin.leads.view.quotes.before` and
`admin.leads.view.quotes.after` still wrap the `lead-quotes` island host, anchored on the lead.

The quote create and edit forms keep every one of their hooks on the exact original names: the tabs,
quote information, address information, attribute form controls, line-item region, save button and
form-controls hooks all sit around the Blade-rendered sections, tabs and island host.
