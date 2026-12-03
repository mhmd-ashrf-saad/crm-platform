<!-- Context: guides/datagrid-label-search.md | Priority: high | Version: 1.0 | Updated: 2026-12-03 -->

# Datagrid Label-Aware Search

The toolbar's search box matches what a cell *shows*, not only what it stores.
Before this, typing `Completed` in the imports listing found nothing while the
grid rendered exactly that word.

## Key points

- **Scope.** Only the toolbar's global search (`filters[all][]`) resolves labels.
  A per-column dropdown already submits the stored value, so it needs no
  mapping.
- **The map is derived, not declared.** `Column::deriveFilterableValueMap()`
  builds `label => value` from `filterable_options`, but only for
  `filterable_type = dropdown` and only for options carrying both keys. Every
  free-text column derives an empty map and behaves exactly as before.
- **`filterable_value_map` overrides the derivation; `[]` opts out.** Ship the
  escape hatch with the derivation, never after it: deriving inverts *any*
  searchable dropdown, which is wrong the moment the label is real user data
  rather than a translated option.
- **Additive OR only.** `DataGrid::processRequestedFilters()` loops the terms
  `Column::resolveSearchTerms()` returns and always adds `orWhere`. The typed
  text is the first term, so the raw `LIKE` on `getColumnName()` is never
  replaced and a free-text column cannot become identifier-only.
- **Two-character floor.** `resolveSearchTerms()` returns the typed text alone
  for an empty map or a term shorter than two characters; a label match is
  case-insensitive and by fragment.

## Related

- The display and export half of the same column → [datagrid-column-seam.md](datagrid-column-seam.md)
- Pinned by `tests/Feature/DataGridLabelFilterTest.php` and
  `tests/Unit/DataGridColumnSearchTermsTest.php`
