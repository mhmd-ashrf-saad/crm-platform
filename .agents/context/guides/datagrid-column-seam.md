<!-- Context: guides/datagrid-column-seam.md | Priority: high | Version: 1.0 | Updated: 2026-12-03 -->

# The Datagrid Column Seam

`Webkul\DataGrid\Column` is the only place a record becomes a cell. A column
that renders one way and exports another is a defect waiting for the first
download, so every column value goes through that class.

## Key points

- **One resolver, two callers.** `Column::resolveValue()` runs the display
  closure. `DataGrid::formatRecords()` calls it for the screen;
  `DataGridExport::map()` calls `resolveExportValue()`, which prefers an
  explicit `export_closure` and otherwise falls back to `resolveValue()`. Never
  read `$record->{$index}` in an exporter — that is how a translated column
  exported its identifier and a date column PHP's string form.
- **A display closure that emits HTML or an array must declare
  `export_closure`.** The scalar guard in `resolveExportValue()` blanks every
  non-scalar, so without it the spreadsheet receives markup verbatim or an empty
  cell. `LeadDataGrid`'s `person_name` shipped an `<a>` into the leads CSV
  exactly once; 17 `export_closure` declarations across 7 datagrids now carry
  the plain-text twin.
- **`export_closure` stays out of `Column::toArray()`.** That payload is
  JSON-encoded to the front end and a closure cannot be encoded; adding it
  breaks every grid's bootstrap.
- **`DataGridExport` implements `WithCustomValueBinder`, keyed on
  `Column::getType()`.** `integer`, `float`, `boolean`, `date` and `datetime`
  bind natively; every other column is written as explicit text, which is what
  keeps `+966500000000` from losing its `+` and `20000.0000` its trailing zeros.
- **An export now carries the rendered form** — locale dates and `US$`-style
  money — across eleven files under `packages/Webkul/Admin/src/DataGrids/`.
  That is intended: an operator's download matches what the screen showed. Do
  not "restore" a raw value without reading the column's own closure first.

## Money columns

`Concerns/FormatsMoneyCells.php` wraps the currency token in
`<bdi dir="ltr"><span class="whitespace-nowrap">` so the grid cannot split it
mid-symbol. That markup must never reach a file, which is why both halves ship
together: `formatMoneyCell()` for the screen and `formatMoneyExportCell()` — the
same `formatBasePrice()` with no isolate and no span — as the column's
`export_closure`.

## Related

- The search half of the same column → [datagrid-label-search.md](datagrid-label-search.md)
- Export coverage → `tests/Feature/DataGridExportTest.php`
