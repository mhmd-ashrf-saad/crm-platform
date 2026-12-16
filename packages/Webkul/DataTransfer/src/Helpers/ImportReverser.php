<?php

namespace Webkul\DataTransfer\Helpers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reverses one import from its ledger rows (crm-bue).
 *
 * Only `create` rows are reversible in this version: the ledger holds no
 * before-image for updates, and a delete import's rows are already gone. A
 * creation is removed only when the ledger can prove it untouched — a snapshot
 * hash recorded by the import itself and still matching, and no related records
 * built on it since. Anything else is refused and reported per row, so an undo
 * never silently cascades away work done after the import.
 */
class ImportReverser
{
    /**
     * Related-record tables whose rows a hard delete of the parent would cascade
     * away (or, for emails, detach): entity_type => [table => column]. Presence
     * of any row refuses the reversal of that record.
     *
     * @var array<string, array<string, string>>
     */
    private const RELATED = [
        'persons' => [
            'leads' => 'person_id',
            'quotes' => 'person_id',
            'activity_participants' => 'person_id',
            'person_tags' => 'person_id',
            'person_activities' => 'person_id',
            'emails' => 'person_id',
            'google_contact_export_batch_items' => 'person_id',
        ],
        'leads' => [
            'lead_products' => 'lead_id',
            'lead_activities' => 'lead_id',
            'lead_tags' => 'lead_id',
            'lead_quotes' => 'lead_id',
            'emails' => 'lead_id',
        ],
        'products' => [
            'lead_products' => 'product_id',
            'product_inventories' => 'product_id',
            'product_activities' => 'product_id',
            'product_tags' => 'product_id',
            'quote_items' => 'product_id',
            'product_channels' => 'product_id',
        ],
    ];

    /**
     * Reverse one import, or only report what would happen when $dryRun.
     *
     * @return array{import_id: int, dry_run: bool, rows: array<int, array{ledger_id: int, entity_type: string, entity_id: int, action: string, source_identifier: string, status: string, reason: string}>}
     */
    public function reverse(int $importId, bool $dryRun = false): array
    {
        $report = [
            'import_id' => $importId,
            'dry_run' => $dryRun,
            'rows' => [],
        ];

        DB::transaction(function () use ($importId, $dryRun, &$report) {
            $ledgerRows = DB::table('import_ledger')
                ->where('import_id', $importId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Reverse in ledger order, but dependents before their parents when a
            // single import ever spans types: children are refused while related
            // records exist, so deleting parents first would refuse everything.
            foreach ($ledgerRows as $ledgerRow) {
                $report['rows'][] = $this->reverseRow($ledgerRow, $dryRun);
            }
        });

        return $report;
    }

    /**
     * @return array{ledger_id: int, entity_type: string, entity_id: int, action: string, source_identifier: string, status: string, reason: string}
     */
    private function reverseRow(object $ledgerRow, bool $dryRun): array
    {
        $base = [
            'ledger_id' => (int) $ledgerRow->id,
            'entity_type' => (string) $ledgerRow->entity_type,
            'entity_id' => (int) $ledgerRow->entity_id,
            'action' => (string) $ledgerRow->action,
            'source_identifier' => (string) $ledgerRow->source_identifier,
        ];

        if (! empty($ledgerRow->reversed_at ?? null)) {
            return $base + ['status' => 'already-reversed', 'reason' => 'already-reversed'];
        }

        if ($ledgerRow->action !== 'create') {
            return $base + [
                'status' => 'refused',
                'reason' => $ledgerRow->action === 'update'
                    ? 'update-not-reversible-no-before-image'
                    : 'delete-not-reversible',
            ];
        }

        $table = ImportLedgerSnapshot::TABLE_MAP[$ledgerRow->entity_type] ?? null;

        if (! $table || ! Schema::hasTable($table)) {
            return $base + ['status' => 'refused', 'reason' => 'unknown-entity-type'];
        }

        if (empty($ledgerRow->snapshot_hash ?? null)) {
            return $base + ['status' => 'refused', 'reason' => 'no-snapshot-cannot-prove-untouched'];
        }

        if (! DB::table($table)->where('id', $ledgerRow->entity_id)->exists()) {
            return $base + ['status' => 'already-absent', 'reason' => 'entity-already-absent'];
        }

        if (ImportLedgerSnapshot::hash($ledgerRow->entity_type, (int) $ledgerRow->entity_id) !== $ledgerRow->snapshot_hash) {
            return $base + ['status' => 'refused', 'reason' => 'modified-since-import'];
        }

        $related = $this->relatedTablesWithRows($ledgerRow->entity_type, (int) $ledgerRow->entity_id);

        if ($related !== []) {
            return $base + [
                'status' => 'refused',
                'reason' => 'has-related-records:'.implode(',', $related),
            ];
        }

        if ($dryRun) {
            return $base + ['status' => 'would-reverse', 'reason' => ''];
        }

        // attribute_values has no FK to the entity, so it is removed explicitly;
        // anything less would orphan values (and collide on persons.unique_id at
        // a later re-import).
        DB::table('attribute_values')
            ->where('entity_type', $ledgerRow->entity_type)
            ->where('entity_id', $ledgerRow->entity_id)
            ->delete();

        DB::table($table)->where('id', $ledgerRow->entity_id)->delete();

        DB::table('import_ledger')
            ->where('id', $ledgerRow->id)
            ->update(['reversed_at' => now()]);

        return $base + ['status' => 'reversed', 'reason' => ''];
    }

    /** @return string[] tables holding at least one row for this entity, in map order */
    private function relatedTablesWithRows(string $entityType, int $entityId): array
    {
        $blocking = [];

        foreach (self::RELATED[$entityType] ?? [] as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            if (DB::table($table)->where($column, $entityId)->exists()) {
                $blocking[] = $table;
            }
        }

        return $blocking;
    }
}
