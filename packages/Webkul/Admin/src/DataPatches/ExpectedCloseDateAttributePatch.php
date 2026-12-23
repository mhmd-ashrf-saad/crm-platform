<?php

namespace Webkul\Admin\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class ExpectedCloseDateAttributePatch implements DataPatch
{
    public const KEY = 'admin.expected-close-date-attribute';

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('attributes')) {
            return;
        }

        $exists = DB::table('attributes')
            ->where('entity_type', 'leads')
            ->where('code', 'expected_close_date')
            ->exists();

        if ($exists) {
            return;
        }

        $now = now();

        DB::table('attributes')->insert([
            'code' => 'expected_close_date',
            'name' => 'Expected Close Date',
            'type' => 'date',
            'entity_type' => 'leads',
            'lookup_type' => null,
            'validation' => null,
            'sort_order' => '8',
            'is_required' => '0',
            'is_unique' => '0',
            'quick_add' => '1',
            'is_user_defined' => '0',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
