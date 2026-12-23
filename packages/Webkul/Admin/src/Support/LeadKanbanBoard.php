<?php

namespace Webkul\Admin\Support;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Prettus\Repository\Criteria\RequestCriteria;
use Webkul\Admin\Http\Resources\LeadResource;
use Webkul\Admin\Http\Resources\StageResource;
use Webkul\DataGrid\ColumnTypes\Date as DateColumn;
use Webkul\Lead\Repositories\LeadRepository;

class LeadKanbanBoard
{
    public function build($pipeline, $stages): array
    {
        $stages = collect($stages)->values();

        if ($stages->isEmpty()) {
            return [];
        }

        $query = app(LeadRepository::class)
            ->pushCriteria(app(RequestCriteria::class))
            ->where('leads.lead_pipeline_id', $pipeline->id)
            ->whereIn('leads.lead_pipeline_stage_id', $stages->pluck('id')->all());

        $userIds = bouncer()->getAuthorizedUserIds();

        if ($userIds !== null) {
            $query->whereIn('leads.user_id', $userIds);
        }

        $this->applyDateRangeFilters($query);

        $aggregates = (clone $query)
            ->toBase()
            ->cloneWithout(['columns', 'orders'])
            ->cloneWithoutBindings(['select', 'order'])
            ->selectRaw('lead_pipeline_stage_id, COUNT(*) as lead_total, SUM(lead_value) as lead_value_sum')
            ->groupBy('lead_pipeline_stage_id')
            ->get()
            ->keyBy('lead_pipeline_stage_id');

        $perPage = 10;
        $currentPage = Paginator::resolveCurrentPage();
        $stageLeads = [];
        $totals = [];
        $allLeads = [];

        foreach ($stages as $stage) {
            $aggregate = $aggregates->get($stage->id);
            $total = $aggregate ? (int) $aggregate->lead_total : 0;
            $totals[$stage->id] = $total;
            $stage->lead_value = $aggregate?->lead_value_sum ?? 0;

            $lastPage = max((int) ceil($total / $perPage), 1);

            if ($total === 0 || $currentPage > $lastPage) {
                $stageLeads[$stage->id] = new EloquentCollection;

                continue;
            }

            $leads = (clone $query)
                ->where('leads.lead_pipeline_stage_id', $stage->id)
                ->orderBy('updated_at', 'desc')
                ->forPage($currentPage, $perPage)
                ->get();

            $stageLeads[$stage->id] = $leads;

            foreach ($leads as $lead) {
                $allLeads[] = $lead;
            }
        }

        if ($allLeads) {
            (new EloquentCollection($allLeads))->load([
                'attribute_values',
                'tags',
                'tags.user',
                'type',
                'source',
                'user',
                'person',
                'person.organization',
                'pipeline',
                'pipeline.stages',
                'stage',
            ]);
        }

        $data = [];

        foreach ($stages as $stage) {
            $paginator = new LengthAwarePaginator(
                $stageLeads[$stage->id] ?? new EloquentCollection,
                $totals[$stage->id],
                $perPage,
                $currentPage,
                ['path' => Paginator::resolveCurrentPath(), 'pageName' => 'page']
            );

            $data[$stage->sort_order] = (new StageResource($stage))->jsonSerialize();

            $data[$stage->sort_order]['leads'] = [
                'data' => LeadResource::collection($paginator),

                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'from' => $paginator->firstItem(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'to' => $paginator->lastItem(),
                    'total' => $paginator->total(),
                ],
            ];
        }

        return $data;
    }

    protected function applyDateRangeFilters($query): void
    {
        foreach ($this->dateColumns() as $index => $columnName) {
            $requestedDates = request($index);

            if (empty($requestedDates)) {
                continue;
            }

            $column = new DateColumn([
                'index' => $index,
                'label' => $index,
                'type' => 'date',
                'filterable' => true,
                'filterable_type' => 'date_range',
            ]);

            $column->setColumnName($columnName);

            $column->processFilter($query, $requestedDates);
        }
    }

    protected function dateColumns(): array
    {
        return [
            'expected_close_date' => 'leads.expected_close_date',
            'created_at' => 'leads.created_at',
        ];
    }
}
