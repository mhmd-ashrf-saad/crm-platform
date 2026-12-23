<?php

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Queries\Reporting\LeadReportingQuery;
use Webkul\Lead\Models\Lead as LeadModel;
use Webkul\Lead\Models\Pipeline;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Models\Type;

uses(DatabaseTransactions::class);

function reportingQueryLeadSetup(): array
{
    Source::query()->firstOrCreate([], ['name' => 'Reporting Query Source']);
    Type::query()->firstOrCreate([], ['name' => 'Reporting Query Type']);

    $pipeline = Pipeline::create([
        'name' => 'Reporting Query Pipeline '.uniqid(),
        'is_default' => 0,
        'rotten_days' => 30,
    ]);

    $open = $pipeline->stages()->create([
        'name' => 'Reporting Query Open',
        'code' => 'new',
        'probability' => 50,
        'sort_order' => 1,
    ]);

    $won = $pipeline->stages()->create([
        'name' => 'Reporting Query Won',
        'code' => 'won',
        'probability' => 100,
        'sort_order' => 2,
    ]);

    $lost = $pipeline->stages()->create([
        'name' => 'Reporting Query Lost',
        'code' => 'lost',
        'probability' => 0,
        'sort_order' => 3,
    ]);

    return [$pipeline, $open, $won, $lost];
}

function reportingQueryLead(Pipeline $pipeline, $stage, array $values = []): LeadModel
{
    return LeadModel::create(array_merge([
        'title' => 'Reporting Query Lead '.uniqid(),
        'lead_value' => 100,
        'status' => 1,
        'user_id' => getDefaultAdmin()->id,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $stage->id,
        'lead_source_id' => Source::query()->value('id'),
        'lead_type_id' => Type::query()->value('id'),
    ], $values));
}

it('groups won lead value by source and type', function () {
    [$pipeline, , $won] = reportingQueryLeadSetup();

    reportingQueryLead($pipeline, $won, ['lead_value' => 250]);
    reportingQueryLead($pipeline, $won, ['lead_value' => 150]);

    $query = app(LeadReportingQuery::class);
    $start = now()->subDay()->startOfDay();
    $end = now()->addDay()->endOfDay();

    $bySource = $query->wonLeadValueBySources([$won->id], $start, $end);

    expect((float) $bySource->first()->total)->toBe(400.0);

    $byType = $query->wonLeadValueByTypes([$won->id], $start, $end);

    expect((float) $byType->first()->total)->toBe(400.0);
});

it('counts only open-stage leads by state', function () {
    [$pipeline, $open, $won, $lost] = reportingQueryLeadSetup();

    reportingQueryLead($pipeline, $open);
    reportingQueryLead($pipeline, $open);
    reportingQueryLead($pipeline, $won);
    reportingQueryLead($pipeline, $lost);

    $rows = app(LeadReportingQuery::class)->openLeadsByStates(
        [$won->id],
        [$lost->id],
        now()->subDay()->startOfDay(),
        now()->addDay()->endOfDay()
    );

    expect($rows)->toHaveCount(1)
        ->and($rows->first()->name)->toBe($open->name)
        ->and((int) $rows->first()->total)->toBe(2);
});

it('buckets over-time lead stats by day', function () {
    [$pipeline, $open] = reportingQueryLeadSetup();

    $first = reportingQueryLead($pipeline, $open, ['lead_value' => 100]);
    $second = reportingQueryLead($pipeline, $open, ['lead_value' => 300]);

    $firstDay = Carbon::parse('2026-02-10 10:00:00');
    $secondDay = Carbon::parse('2026-02-11 10:00:00');

    DB::table('leads')->where('id', $first->id)->update(['created_at' => $firstDay]);
    DB::table('leads')->where('id', $second->id)->update(['created_at' => $secondDay]);

    $rows = app(LeadReportingQuery::class)->overTimeStats(
        [$open->id],
        $firstDay->copy()->startOfDay(),
        $secondDay->copy()->endOfDay(),
        'leads.lead_value',
        'created_at',
        'day'
    )->keyBy('date');

    expect((int) $rows['2026-02-10']->count)->toBe(1)
        ->and((float) $rows['2026-02-10']->total)->toBe(100.0)
        ->and((int) $rows['2026-02-11']->count)->toBe(1)
        ->and((float) $rows['2026-02-11']->total)->toBe(300.0);
});
