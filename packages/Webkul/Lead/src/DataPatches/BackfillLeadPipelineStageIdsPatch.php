<?php

namespace Webkul\Lead\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class BackfillLeadPipelineStageIdsPatch implements DataPatch
{
    public const KEY = 'lead.backfill-lead-pipeline-stage-ids';

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('leads')
            || ! Schema::hasColumn('leads', 'lead_stage_id')
            || ! Schema::hasColumn('leads', 'lead_pipeline_stage_id')) {
            return;
        }

        DB::table('leads')
            ->whereNotNull('lead_stage_id')
            ->whereNull('lead_pipeline_stage_id')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('leads')
                        ->where('id', $row->id)
                        ->update(['lead_pipeline_stage_id' => $row->lead_stage_id]);
                }
            });
    }
}
