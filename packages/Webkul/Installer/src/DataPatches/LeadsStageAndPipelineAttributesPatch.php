<?php

namespace Webkul\Installer\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class LeadsStageAndPipelineAttributesPatch implements DataPatch
{
    public const KEY = 'installer.leads-stage-and-pipeline-attributes';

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
                'code' => 'lead_pipeline_id',
                'name' => trans('installer::app.seeders.attributes.leads.pipeline'),
                'type' => 'lookup',
                'entity_type' => 'leads',
                'lookup_type' => 'lead_pipelines',
                'validation' => null,
                'sort_order' => '9',
                'is_required' => '1',
                'is_unique' => '0',
                'quick_add' => '1',
                'is_user_defined' => '0',
            ],
            [
                'code' => 'lead_pipeline_stage_id',
                'name' => trans('installer::app.seeders.attributes.leads.stage'),
                'type' => 'lookup',
                'entity_type' => 'leads',
                'lookup_type' => 'lead_pipeline_stages',
                'validation' => null,
                'sort_order' => '10',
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
