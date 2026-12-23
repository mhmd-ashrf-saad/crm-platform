<?php

namespace Webkul\WebForm\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class DetachPipelineAttributesFromWebFormsPatch implements DataPatch
{
    public const KEY = 'webform.detach-pipeline-attributes';

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('web_form_attributes') || ! Schema::hasTable('attributes')) {
            return;
        }

        $ids = DB::table('attributes')
            ->whereIn('code', ['lead_pipeline_id', 'lead_pipeline_stage_id'])
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            DB::table('web_form_attributes')->whereIn('attribute_id', $ids)->delete();
        }
    }
}
