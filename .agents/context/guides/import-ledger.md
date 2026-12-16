<!-- Context: guides/import-ledger.md | Priority: high | Version: 1.1 | Updated: 2026-12-13 -->

# The Import Ledger

`import_ledger` answers "which records did this import write, and from which CSV
line". It is the index an undo needs, so it must be complete and must not
outlive a rollback.

## Key points

- **One row per written record**: `(import_id, import_batch_id, entity_type,
  entity_id, action, source_identifier)`, under a unique key on the first four,
  so a retried batch cannot duplicate an entry. Deletes are recorded too, or
  undoing a delete import would have no ids to restore.
- **`AbstractImporter::recordLedger()` is the only writer**, through
  `DB::table()->insertOrIgnore()` inside the batch transaction — no model and no
  events, so a bookkeeping row fires no observer. It is the last statement of
  every save path, which is what makes a ledger failure roll the entity write
  back with it.
- **Ids are resolved after the write.** `upsert()` returns a count, not ids, and
  `LAST_INSERT_ID()` arithmetic is unsafe under MySQL's default autoinc lock
  mode. Each importer reuses the lookup it already ran; the lead insert path
  filters the post-insert title match by a `MAX(id)` watermark taken before the
  insert, so a pre-existing row with the same title is not recorded as this
  import's creation. Persons resolve the same way: a `MAX(id)` watermark before
  the insert, and the recorded email is the first of the person's emails that
  was actually in the insert set, so a pre-existing person sharing an email is
  never recorded as this import's creation.
- **Lead creates are idempotent on (title, person).** A row without an id that
  already exists for the same contact is skipped at validation
  (`duplicated_title`; a within-file seen-set covers the not-yet-inserted
  repeat), and `prepareLeads()` re-checks the pair before inserting, so a
  retried batch does not re-insert and its attribute values attach to the
  original lead. The `MAX(id)` watermark stays as the ledger floor. The same
  title for a different contact still creates a distinct lead — title alone is
  not unique by design, so it is never an update key. That pair keys every
  within-batch structure too (pending inserts, attribute values, lead
  storage, product linking), so two same-title rows for different contacts in
  one batch stay two leads rather than collapsing onto the last row.
- **Both import paths are transactional.** The synchronous path is wrapped by
  `Import::start()`; the queued one by `Jobs\Import\ImportBatch` in
  `DB::transaction()`. Removing that wrap breaks the rollback claim silently —
  `tests/Feature/Settings/DataTransfer/ImportLedgerTest.php` is what fails.
- **No before-image column.** Reversing an update needs the previous values, and
  storing them belongs to the undo work this table unblocks, not to the table.
  Adding a column is a migration; adding one without the undo consumer is dead
  weight.

## Related

- The importer and its batch paths → `packages/Webkul/DataTransfer/`
- Queue semantics on the deployed instance → [../operations/deployment-homelab.md](../operations/deployment-homelab.md)
