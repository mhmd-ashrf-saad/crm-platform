<?php

namespace Webkul\DataTransfer\Helpers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A fingerprint of an imported record as the import left it: its own row plus
 * every attribute_values row hanging off it. The ledger stores the hash (crm-bue)
 * so a later undo can prove the record was not touched since — or refuse when it
 * cannot. Imports fire no model events and write no reliable timestamps, so
 * nothing else can prove that.
 */
class ImportLedgerSnapshot
{
    /** @var array<string, string> ledger entity_type => table */
    public const TABLE_MAP = [
        'leads' => 'leads',
        'persons' => 'persons',
        'products' => 'products',
    ];

    public static function hash(string $entityType, int $entityId): ?string
    {
        $table = self::TABLE_MAP[$entityType] ?? null;

        if (! $table || ! Schema::hasTable($table)) {
            return null;
        }

        $entity = DB::table($table)->where('id', $entityId)->first();

        if (! $entity) {
            return null;
        }

        $attributeValues = DB::table('attribute_values')
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->orderBy('attribute_id')
            ->get()
            ->map(fn ($row) => self::canonical((array) $row))
            ->all();

        return hash('sha256', json_encode([
            'entity' => self::canonical((array) $entity),
            'attribute_values' => $attributeValues,
        ], JSON_INVALID_UTF8_SUBSTITUTE) ?: '');
    }

    /** @return array<string, mixed> */
    private static function canonical(array $row): array
    {
        ksort($row);

        return $row;
    }
}
