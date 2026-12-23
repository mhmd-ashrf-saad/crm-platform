<?php

namespace Webkul\Installer\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class OrganizationSalesOwnerAttributePatch implements DataPatch
{
    public const KEY = 'installer.organization-sales-owner-attribute';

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
            ->where('entity_type', 'organizations')
            ->where('code', 'user_id')
            ->exists();

        if ($exists) {
            return;
        }

        $now = now();

        DB::table('attributes')->insert([
            'code' => 'user_id',
            'name' => trans('installer::app.seeders.attributes.organizations.sales-owner'),
            'type' => 'lookup',
            'entity_type' => 'organizations',
            'lookup_type' => 'users',
            'validation' => null,
            'sort_order' => '5',
            'is_required' => '0',
            'is_unique' => '0',
            'quick_add' => '1',
            'is_user_defined' => '0',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
