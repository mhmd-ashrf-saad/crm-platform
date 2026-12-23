<?php

namespace Webkul\Installer\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class WarehouseAttributesPatch implements DataPatch
{
    public const KEY = 'installer.warehouse-attributes';

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('attributes')) {
            return;
        }

        $rows = [
            [
                'code' => 'name',
                'name' => trans('installer::app.seeders.attributes.warehouses.name'),
                'type' => 'text',
                'entity_type' => 'warehouses',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => '1',
                'is_required' => '1',
                'is_unique' => '0',
                'quick_add' => '1',
                'is_user_defined' => '0',
            ],
            [
                'code' => 'description',
                'name' => trans('installer::app.seeders.attributes.warehouses.description'),
                'type' => 'textarea',
                'entity_type' => 'warehouses',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => '2',
                'is_required' => '0',
                'is_unique' => '0',
                'quick_add' => '1',
                'is_user_defined' => '0',
            ],
            [
                'code' => 'contact_name',
                'name' => trans('installer::app.seeders.attributes.warehouses.contact-name'),
                'type' => 'text',
                'entity_type' => 'warehouses',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => '3',
                'is_required' => '1',
                'is_unique' => '0',
                'quick_add' => '1',
                'is_user_defined' => '0',
            ],
            [
                'code' => 'contact_emails',
                'name' => trans('installer::app.seeders.attributes.warehouses.contact-emails'),
                'type' => 'email',
                'entity_type' => 'warehouses',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => '4',
                'is_required' => '1',
                'is_unique' => '1',
                'quick_add' => '1',
                'is_user_defined' => '0',
            ],
            [
                'code' => 'contact_numbers',
                'name' => trans('installer::app.seeders.attributes.warehouses.contact-numbers'),
                'type' => 'phone',
                'entity_type' => 'warehouses',
                'lookup_type' => null,
                'validation' => 'numeric',
                'sort_order' => '5',
                'is_required' => '0',
                'is_unique' => '1',
                'quick_add' => '1',
                'is_user_defined' => '0',
            ],
            [
                'code' => 'contact_address',
                'name' => trans('installer::app.seeders.attributes.warehouses.contact-address'),
                'type' => 'address',
                'entity_type' => 'warehouses',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => '6',
                'is_required' => '1',
                'is_unique' => '0',
                'quick_add' => '1',
                'is_user_defined' => '0',
            ],
        ];

        $now = now();

        foreach ($rows as $row) {
            $exists = DB::table('attributes')
                ->where('entity_type', $row['entity_type'])
                ->where('code', $row['code'])
                ->exists();

            if (! $exists) {
                DB::table('attributes')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
