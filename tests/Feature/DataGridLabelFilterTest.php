<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Webkul\User\Models\Role;

uses(DatabaseTransactions::class);

// Filters come through the toolbar search's own request shape, `filters[all][]`, not a hand-built query.
function insertImportRowForSearch(string $type, string $state): int
{
    return DB::table('imports')->insertGetId([
        'state' => $state,
        'type' => $type,
        'action' => 'create',
        'validation_strategy' => 'stop-on-errors',
        'field_separator' => ',',
        'file_path' => 'imports/label-search.csv',
        'summary' => json_encode(['created' => 0, 'updated' => 0]),
        'started_at' => now(),
        'completed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function importStateLabel(string $state): string
{
    return trans('admin::app.settings.data-transfer.imports.index.datagrid.states.'.$state);
}

function searchImportsGrid(string $typed): array
{
    $response = test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get(route('admin.settings.data_transfer.imports.index', ['filters' => ['all' => [$typed]]]));

    $response->assertOk();

    return collect($response->json('records'))->pluck('id')->map(fn ($id) => (int) $id)->all();
}

it('finds an imports row by the state label the grid prints', function () {
    $id = insertImportRowForSearch('leads', 'completed');

    expect(searchImportsGrid(importStateLabel('completed')))->toContain($id);
});

it('still finds an imports row by the stored state identifier', function () {
    $id = insertImportRowForSearch('leads', 'completed');

    expect(searchImportsGrid('completed'))->toContain($id);
});

it('does not return a row whose state label the search does not name', function () {
    $completed = insertImportRowForSearch('leads', 'completed');

    $validated = insertImportRowForSearch('leads', 'validated');

    $ids = searchImportsGrid(importStateLabel('validated'));

    expect($ids)->toContain($validated)
        ->and($ids)->not->toContain($completed);
});

it('keeps a free-text column searching on the stored text a fragment names', function () {
    $role = Role::create([
        'name' => 'Label Search Operator '.uniqid(),
        'description' => 'label search',
        'permission_type' => 'custom',
    ]);

    $response = test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get(route('admin.settings.roles.index', ['filters' => ['all' => ['Label Search Operator']]]));

    $response->assertOk();

    $ids = collect($response->json('records'))->pluck('id')->map(fn ($id) => (int) $id)->all();

    expect($ids)->toContain($role->id);
});
