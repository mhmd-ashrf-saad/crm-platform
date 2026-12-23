<?php

namespace Webkul\Installer\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class PersonJobTitleAttributePatch implements DataPatch
{
    public const KEY = 'installer.person-job-title-attribute';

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
            ->where('entity_type', 'persons')
            ->where('code', 'job_title')
            ->exists();

        if ($exists) {
            return;
        }

        $now = now();

        DB::table('attributes')->insert([
            'code' => 'job_title',
            'name' => trans('installer::app.seeders.attributes.persons.job-title'),
            'type' => 'text',
            'entity_type' => 'persons',
            'lookup_type' => null,
            'validation' => null,
            'sort_order' => '4',
            'is_required' => '0',
            'is_unique' => '0',
            'quick_add' => '1',
            'is_user_defined' => '0',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
