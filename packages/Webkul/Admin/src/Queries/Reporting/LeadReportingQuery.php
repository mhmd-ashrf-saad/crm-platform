<?php

namespace Webkul\Admin\Queries\Reporting;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Webkul\Lead\Repositories\LeadRepository;

class LeadReportingQuery
{
    public function __construct(protected LeadRepository $leadRepository) {}

    public function wonLeadValueBySources(array $wonStageIds, Carbon $startDate, Carbon $endDate)
    {
        return $this->leadRepository
            ->resetModel()
            ->select(
                'lead_sources.name',
                DB::raw('SUM(lead_value) as total')
            )
            ->leftJoin('lead_sources', 'leads.lead_source_id', '=', 'lead_sources.id')
            ->whereIn('lead_pipeline_stage_id', $wonStageIds)
            ->whereBetween('leads.created_at', [$startDate, $endDate])
            ->groupBy('lead_source_id')
            ->get();
    }

    public function wonLeadValueByTypes(array $wonStageIds, Carbon $startDate, Carbon $endDate)
    {
        return $this->leadRepository
            ->resetModel()
            ->select(
                'lead_types.name',
                DB::raw('SUM(lead_value) as total')
            )
            ->leftJoin('lead_types', 'leads.lead_type_id', '=', 'lead_types.id')
            ->whereIn('lead_pipeline_stage_id', $wonStageIds)
            ->whereBetween('leads.created_at', [$startDate, $endDate])
            ->groupBy('lead_type_id')
            ->get();
    }

    public function openLeadsByStates(array $wonStageIds, array $lostStageIds, Carbon $startDate, Carbon $endDate)
    {
        return $this->leadRepository
            ->resetModel()
            ->select(
                'lead_pipeline_stages.name',
                DB::raw('COUNT(lead_value) as total')
            )
            ->leftJoin('lead_pipeline_stages', 'leads.lead_pipeline_stage_id', '=', 'lead_pipeline_stages.id')
            ->whereNotIn('lead_pipeline_stage_id', $wonStageIds)
            ->whereNotIn('lead_pipeline_stage_id', $lostStageIds)
            ->whereBetween('leads.created_at', [$startDate, $endDate])
            ->groupBy('lead_pipeline_stage_id')
            ->orderByDesc('total')
            ->get();
    }

    public function overTimeStats(array $stageIds, Carbon $startDate, Carbon $endDate, string $valueColumn, string $dateColumn, string $period)
    {
        $groupColumn = match ($period) {
            'day' => "DATE($dateColumn)",
            'week' => "DATE_FORMAT($dateColumn, '%Y-%u')",
            'month' => "DATE_FORMAT($dateColumn, '%Y-%m')",
            'year' => "YEAR($dateColumn)",
            default => "DATE($dateColumn)",
        };

        return $this->leadRepository
            ->resetModel()
            ->select(
                DB::raw("$groupColumn AS date"),
                DB::raw('COUNT(DISTINCT id) AS count'),
                DB::raw('SUM('.DB::getTablePrefix()."$valueColumn) AS total")
            )
            ->whereIn('lead_pipeline_stage_id', $stageIds)
            ->whereBetween($dateColumn, [$startDate, $endDate])
            ->groupBy(DB::raw($groupColumn))
            ->orderBy(DB::raw($groupColumn))
            ->get();
    }
}
