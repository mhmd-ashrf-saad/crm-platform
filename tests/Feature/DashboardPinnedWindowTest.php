<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function pinnedWindowPipeline(): Pipeline
{
    $pipeline = Pipeline::create([
        'name' => 'Dashboard Window Pipeline '.uniqid(),
        'is_default' => 0,
        'rotten_days' => 30,
    ]);

    $pipeline->stages()->create([
        'name' => 'New',
        'code' => 'new',
        'probability' => 100,
        'sort_order' => 1,
    ]);

    return $pipeline;
}

function pinnedWindowLead(User $owner, Pipeline $pipeline, string $createdAt): Lead
{
    $person = app(PersonRepository::class)->create([
        'name' => 'Dashboard Window '.uniqid(),
        'entity_type' => 'persons',
        'emails' => [['value' => uniqid().'@example.invalid', 'label' => 'work']],
        'user_id' => $owner->id,
    ]);

    $lead = Lead::create([
        'title' => 'Dashboard Window Lead '.uniqid(),
        'user_id' => $owner->id,
        'person_id' => $person->id,
        'lead_value' => 1000,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
    ]);

    DB::table('leads')->where('id', $lead->id)->update([
        'created_at' => Carbon::parse($createdAt),
    ]);

    return $lead;
}

it('pins every dashboard widget island to the start and end in the page URL', function () {
    securityTestPipeline();

    $expected = [
        'dashboard-over-all' => 'over-all',
        'dashboard-revenue-stats' => 'revenue-stats',
        'dashboard-total-leads' => 'total-leads',
        'dashboard-top-selling-products' => 'top-selling-products',
        'dashboard-top-persons' => 'top-persons',
        'dashboard-open-leads-by-states' => 'open-leads-by-states',
        'dashboard-revenue-by-sources' => 'revenue-by-sources',
        'dashboard-revenue-by-types' => 'revenue-by-types',
    ];

    $response = test()->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.dashboard.index', [
            'start' => '2026-10-01',
            'end' => '2026-10-31',
        ]));

    $response->assertOk();

    $document = new DOMDocument;

    @$document->loadHTML($response->getContent());

    $configs = [];

    foreach ((new DOMXPath($document))->query('//script[@data-island-config]') as $script) {
        if (! $script instanceof DOMElement) {
            continue;
        }

        $name = $script->getAttribute('data-island-config');

        if (str_starts_with($name, 'dashboard-')) {
            $configs[$name] = json_decode($script->textContent, true);
        }
    }

    expect(array_keys($configs))->toEqualCanonicalizing(array_keys($expected));

    foreach ($expected as $name => $widget) {
        expect($configs[$name]['widget'])->toBe($widget)
            ->and($configs[$name]['filters'])->toBe([
                'start' => '2026-10-01',
                'end' => '2026-10-31',
            ]);
    }
});

it('reports dashboard statistics for the requested start and end window', function (string $start, string $end, int $expected) {
    $admin = getDefaultAdmin();

    $pipeline = pinnedWindowPipeline();

    pinnedWindowLead($admin, $pipeline, '2026-10-05 09:00:00');
    pinnedWindowLead($admin, $pipeline, '2026-10-20 09:00:00');
    pinnedWindowLead($admin, $pipeline, '2026-11-10 09:00:00');

    $current = test()->actingAs($admin, 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
        ->get(route('admin.dashboard.stats', [
            'type' => 'over-all',
            'pipeline_id' => $pipeline->id,
            'start' => $start,
            'end' => $end,
        ]))
        ->assertOk()
        ->json('statistics.total_leads.current');

    expect($current)->toBe($expected);
})->with([
    'October window' => ['2026-10-01', '2026-10-31', 2],
    'November window' => ['2026-11-01', '2026-11-30', 1],
]);
