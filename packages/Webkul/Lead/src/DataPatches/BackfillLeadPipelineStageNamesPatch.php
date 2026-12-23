<?php

namespace Webkul\Lead\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class BackfillLeadPipelineStageNamesPatch implements DataPatch
{
    public const KEY = 'lead.backfill-pipeline-stage-names';

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('lead_pipeline_stages') || ! Schema::hasTable('lead_stages')) {
            return;
        }

        if (! Schema::hasColumn('lead_pipeline_stages', 'lead_stage_id')
            || ! Schema::hasColumn('lead_pipeline_stages', 'code')
            || ! Schema::hasColumn('lead_pipeline_stages', 'name')) {
            return;
        }

        DB::table('lead_pipeline_stages')
            ->whereNotNull('lead_stage_id')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                $stages = DB::table('lead_stages')
                    ->whereIn('id', $rows->pluck('lead_stage_id')->unique()->values())
                    ->get(['id', 'code', 'name'])
                    ->keyBy('id');

                foreach ($rows as $row) {
                    $stage = $stages->get($row->lead_stage_id);

                    if ($stage === null) {
                        continue;
                    }

                    $update = [];

                    if ($row->code === null) {
                        $update['code'] = $stage->code;
                    }

                    if ($row->name === null) {
                        $update['name'] = $stage->name;
                    }

                    if ($update !== []) {
                        DB::table('lead_pipeline_stages')->where('id', $row->id)->update($update);
                    }
                }
            });
    }
}
