<?php

namespace Webkul\Attribute\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class BackfillAttributeValuesUniqueIdPatch implements DataPatch
{
    public const KEY = 'attribute.backfill-attribute-values-unique-id';

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('attribute_values') || ! Schema::hasColumn('attribute_values', 'unique_id')) {
            return;
        }

        DB::table('attribute_values')
            ->whereNull('unique_id')
            ->update([
                'unique_id' => DB::raw("CONCAT(entity_id, '|', attribute_id)"),
            ]);
    }
}
