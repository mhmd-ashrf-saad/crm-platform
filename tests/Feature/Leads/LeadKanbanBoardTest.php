<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Models\Stage;
use Webkul\Lead\Models\Type;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function leadKanbanPipeline(array $stageSpecs = [[1, 'Stage 1'], [2, 'Stage 2'], [3, 'Stage 3']]): Pipeline
{
    $pipeline = Pipeline::create([
        'name' => 'Kanban Test Pipeline '.uniqid(),
        'is_default' => 0,
        'rotten_days' => 30,
    ]);

    foreach ($stageSpecs as [$sortOrder, $name]) {
        leadKanbanStage($pipeline, $name, $sortOrder);
    }

    return $pipeline;
}

function leadKanbanStage(Pipeline $pipeline, string $name, int $sortOrder): Stage
{
    return $pipeline->stages()->create([
        'name' => $name,
        'code' => 'kanban-'.uniqid(),
        'probability' => 100,
        'sort_order' => $sortOrder,
    ]);
}

function leadKanbanLead(Stage $stage, array $overrides = []): Lead
{
    $admin = getDefaultAdmin();

    if (! Source::query()->count()) {
        Source::create(['name' => 'Kanban Source']);
    }

    if (! Type::query()->count()) {
        Type::create(['name' => 'Kanban Type']);
    }

    return Lead::create(array_merge([
        'title' => 'Kanban Lead '.uniqid(),
        'lead_value' => 100,
        'status' => 1,
        'user_id' => $admin->id,
        'lead_source_id' => Source::query()->value('id'),
        'lead_type_id' => Type::query()->value('id'),
        'lead_pipeline_id' => $stage->lead_pipeline_id,
        'lead_pipeline_stage_id' => $stage->id,
    ], $overrides));
}

function leadKanbanUrl(Pipeline $pipeline, array $params = []): string
{
    return route('admin.leads.get').'?'.http_build_query(array_merge([
        'pipeline_id' => $pipeline->id,
        'search' => '',
        'searchFields' => '',
        'limit' => 10,
    ], $params));
}

function leadKanbanGet(Pipeline $pipeline, array $params = [])
{
    return test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->getJson(leadKanbanUrl($pipeline, $params));
}

function leadKanbanScopeUser(string $viewPermission): User
{
    $role = Role::create([
        'name' => 'kanban-'.uniqid(),
        'description' => 'test',
        'permission_type' => 'all',
    ]);

    return User::create([
        'name' => 'Kanban User',
        'email' => uniqid().'@example.com',
        'password' => bcrypt('password'),
        'status' => 1,
        'view_permission' => $viewPermission,
        'role_id' => $role->id,
    ]);
}

it('keeps the kanban response shape, stage order, totals and pagination metadata', function () {
    $pipeline = leadKanbanPipeline();
    $stages = $pipeline->stages()->get();

    leadKanbanLead($stages[0], ['title' => 'First stage lead', 'lead_value' => 1000]);
    leadKanbanLead($stages[0], ['title' => 'Second stage lead', 'lead_value' => 378]);
    leadKanbanLead($stages[1], ['title' => 'Second stage only lead', 'lead_value' => 50]);

    $response = leadKanbanGet($pipeline)->assertOk();

    $json = $response->json();

    expect(array_map('strval', array_keys($json)))->toBe(['1', '2', '3']);

    $stageKeys = [
        'id',
        'code',
        'name',
        'lead_value',
        'formatted_lead_value',
        'is_user_defined',
        'sort_order',
        'lead_pipeline_id',
        'created_at',
        'updated_at',
        'leads',
    ];

    expect(array_keys($json[1]))->toBe($stageKeys);
    expect(array_keys($json[2]))->toBe($stageKeys);
    expect(array_keys($json[3]))->toBe($stageKeys);

    expect($json[1]['lead_value'])->toBe('1378.0000');
    expect($json[2]['lead_value'])->toBe('50.0000');
    expect($json[3]['lead_value'])->toBe(0);

    expect(array_keys($json[1]['leads']))->toBe(['data', 'meta']);
    expect($json[1]['leads']['meta'])->toBe([
        'current_page' => 1,
        'from' => 1,
        'last_page' => 1,
        'per_page' => 10,
        'to' => 2,
        'total' => 2,
    ]);

    expect($json[3]['leads']['meta'])->toBe([
        'current_page' => 1,
        'from' => null,
        'last_page' => 1,
        'per_page' => 10,
        'to' => null,
        'total' => 0,
    ]);

    $lead = $json[1]['leads']['data'][0];

    expect(array_keys($lead))->toBe([
        'id',
        'title',
        'lead_value',
        'formatted_lead_value',
        'status',
        'expected_close_date',
        'rotten_days',
        'closed_at',
        'created_at',
        'updated_at',
        'person',
        'user',
        'type',
        'source',
        'pipeline',
        'stage',
        'tags',
    ]);

    expect($lead['user']['id'])->toBe(getDefaultAdmin()->id);
    expect($lead['pipeline']['id'])->toBe($pipeline->id);
    expect($lead['stage']['id'])->toBe($stages[0]->id);
});

it('paginates each stage independently and honours the stage filter', function () {
    $pipeline = leadKanbanPipeline([[1, 'Paged stage'], [2, 'Short stage']]);
    $stages = $pipeline->stages()->get();

    foreach (range(0, 11) as $index) {
        $lead = leadKanbanLead($stages[0], [
            'title' => sprintf('Paged lead %02d', $index),
            'lead_value' => 10,
        ]);

        DB::table('leads')->where('id', $lead->id)->update([
            'updated_at' => now()->subMinutes($index),
        ]);
    }

    leadKanbanLead($stages[1], ['title' => 'Short stage lead', 'lead_value' => 20]);

    $first = leadKanbanGet($pipeline, ['page' => 1])->assertOk()->json();

    expect(collect($first[1]['leads']['data'])->pluck('title')->all())
        ->toBe(collect(range(0, 9))->map(fn ($i) => sprintf('Paged lead %02d', $i))->all());
    expect($first[1]['leads']['meta'])->toBe([
        'current_page' => 1,
        'from' => 1,
        'last_page' => 2,
        'per_page' => 10,
        'to' => 10,
        'total' => 12,
    ]);

    $second = leadKanbanGet($pipeline, ['page' => 2])->assertOk()->json();

    expect(collect($second[1]['leads']['data'])->pluck('title')->all())
        ->toBe(['Paged lead 10', 'Paged lead 11']);
    expect($second[1]['leads']['meta'])->toBe([
        'current_page' => 2,
        'from' => 11,
        'last_page' => 2,
        'per_page' => 10,
        'to' => 12,
        'total' => 12,
    ]);
    expect($second[2]['leads']['data'])->toBe([]);
    expect($second[2]['leads']['meta'])->toBe([
        'current_page' => 2,
        'from' => null,
        'last_page' => 1,
        'per_page' => 10,
        'to' => null,
        'total' => 1,
    ]);

    $beyond = leadKanbanGet($pipeline, ['page' => 9])->assertOk()->json();

    expect($beyond[1]['leads']['data'])->toBe([]);
    expect($beyond[1]['leads']['meta'])->toBe([
        'current_page' => 9,
        'from' => null,
        'last_page' => 2,
        'per_page' => 10,
        'to' => null,
        'total' => 12,
    ]);

    $filtered = leadKanbanGet($pipeline, [
        'pipeline_stage_id' => $stages[0]->id,
        'page' => 2,
    ])->assertOk()->json();

    expect(array_map('strval', array_keys($filtered)))->toBe(['1']);
    expect(collect($filtered[1]['leads']['data'])->pluck('title')->all())
        ->toBe(['Paged lead 10', 'Paged lead 11']);
});

it('keeps search, date range and ownership scope filters', function () {
    $pipeline = leadKanbanPipeline([[1, 'Filtered stage']]);
    $stage = $pipeline->stages()->first();

    $matching = leadKanbanLead($stage, [
        'title' => 'Alpha match',
        'lead_value' => 100,
        'expected_close_date' => now()->addDays(5)->format('Y-m-d'),
    ]);
    $old = leadKanbanLead($stage, [
        'title' => 'Beta old',
        'lead_value' => 200,
        'expected_close_date' => now()->addDays(40)->format('Y-m-d'),
    ]);

    DB::table('leads')->where('id', $matching->id)->update([
        'created_at' => now()->subDays(2),
        'updated_at' => now()->subDays(2),
    ]);
    DB::table('leads')->where('id', $old->id)->update([
        'created_at' => now()->subDays(40),
        'updated_at' => now()->subDays(40),
    ]);

    $search = leadKanbanGet($pipeline, [
        'search' => 'title:Alpha;',
        'searchFields' => 'title:like;',
    ])->assertOk()->json();

    expect(collect($search[1]['leads']['data'])->pluck('id')->all())->toBe([$matching->id]);
    expect($search[1]['lead_value'])->toBe('100.0000');

    $from = now()->subDays(10)->format('Y-m-d');
    $to = now()->format('Y-m-d');

    $dateFiltered = leadKanbanGet($pipeline, [
        'created_at' => [[$from, $to]],
    ])->assertOk()->json();

    expect(collect($dateFiltered[1]['leads']['data'])->pluck('id')->all())->toBe([$matching->id]);
    expect($dateFiltered[1]['lead_value'])->toBe('100.0000');

    $closeFiltered = leadKanbanGet($pipeline, [
        'expected_close_date' => [[now()->format('Y-m-d'), now()->addDays(10)->format('Y-m-d')]],
    ])->assertOk()->json();

    expect(collect($closeFiltered[1]['leads']['data'])->pluck('id')->all())->toBe([$matching->id]);

    $owner = leadKanbanScopeUser('individual');
    $outsiderLead = leadKanbanLead($stage, [
        'title' => 'Other owner lead',
        'lead_value' => 900,
        'user_id' => getDefaultAdmin()->id,
    ]);
    $ownLead = leadKanbanLead($stage, [
        'title' => 'Own lead',
        'lead_value' => 300,
        'user_id' => $owner->id,
    ]);

    $scoped = test()
        ->actingAs($owner, 'user')
        ->getJson(leadKanbanUrl($pipeline))
        ->assertOk()
        ->json();

    expect(collect($scoped[1]['leads']['data'])->pluck('id')->all())->toBe([$ownLead->id]);
    expect($scoped[1]['lead_value'])->toBe('300.0000');
    expect($scoped[1]['leads']['meta']['total'])->toBe(1);
});

it('keeps kanban totals when request criteria select and order parameters are supplied', function () {
    $pipeline = leadKanbanPipeline([[1, 'Criteria stage']]);
    $stage = $pipeline->stages()->first();

    leadKanbanLead($stage, ['title' => 'Criteria lead one', 'lead_value' => 100]);
    leadKanbanLead($stage, ['title' => 'Criteria lead two', 'lead_value' => 250]);

    $sqlMode = DB::selectOne('SELECT @@SESSION.sql_mode AS mode')->mode;

    DB::statement("SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

    try {
        $json = leadKanbanGet($pipeline, [
            'filter' => 'leads.id;leads.title;leads.lead_value',
            'orderBy' => 'title',
            'sortedBy' => 'desc',
            'withCount' => 'tags',
        ])->assertOk()->json();
    } finally {
        DB::statement("SET SESSION sql_mode = '".$sqlMode."'");
    }

    expect($json[1]['lead_value'])->toBe('350.0000');
    expect($json[1]['leads']['meta']['total'])->toBe(2);
    expect(array_column($json[1]['leads']['data'], 'title'))->toBe(['Criteria lead two', 'Criteria lead one']);
});

it('returns zero lead value when every lead in a stage has no value', function () {
    $pipeline = leadKanbanPipeline([[1, 'Null value stage']]);
    $stage = $pipeline->stages()->first();

    leadKanbanLead($stage, ['title' => 'Null value lead', 'lead_value' => null]);

    $json = leadKanbanGet($pipeline)->assertOk()->json();

    expect($json[1]['lead_value'])->toBe(0);
    expect($json[1]['leads']['meta']['total'])->toBe(1);
});

it('denies leads when a group-scoped user has no group members', function () {
    $pipeline = leadKanbanPipeline([[1, 'Empty group stage']]);
    $stage = $pipeline->stages()->first();

    leadKanbanLead($stage, ['title' => 'Hidden group lead', 'lead_value' => 400]);

    $user = leadKanbanScopeUser('group');

    $json = test()
        ->actingAs($user, 'user')
        ->getJson(leadKanbanUrl($pipeline))
        ->assertOk()
        ->json();

    expect($json[1]['lead_value'])->toBe(0);
    expect($json[1]['leads']['meta']['total'])->toBe(0);
    expect($json[1]['leads']['data'])->toBe([]);
});

it('keeps the kanban query count bounded as stages and leads grow', function () {
    $pipeline = leadKanbanPipeline([
        [1, 'Stage 1'],
        [2, 'Stage 2'],
        [3, 'Stage 3'],
        [4, 'Stage 4'],
        [5, 'Stage 5'],
    ]);

    foreach ($pipeline->stages()->get() as $stage) {
        foreach (range(1, 12) as $index) {
            leadKanbanLead($stage, [
                'title' => "Lead {$stage->sort_order}-{$index}",
                'lead_value' => 10,
                'lead_source_id' => null,
                'lead_type_id' => null,
            ]);
        }
    }

    $queries = [];

    DB::listen(function ($query) use (&$queries) {
        $queries[] = $query->sql;
    });

    $response = leadKanbanGet($pipeline)->assertOk();

    expect($response->json()[1]['leads']['meta']['total'])->toBe(12);
    expect($response->json()[5]['leads']['data'])->toHaveCount(10);
    expect(count($queries))->toBeLessThanOrEqual(25);
});
