<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Webkul\Core\ViewRenderEventManager;

uses(DatabaseTransactions::class);

/** Every view_render_event hook the rebuilt leads table + datagrid composite must keep firing. */
function rebuiltLeadsPreservedHooks(): array
{
    return [
        'admin.leads.index.header.before',
        'admin.leads.index.header.left.before',
        'admin.leads.index.header.left.after',
        'admin.leads.index.header.right.before',
        'admin.leads.index.header.right.after',
        'admin.leads.index.header.after',
        'admin.leads.index.content.before',
        'admin.leads.index.table.before',
        'admin.leads.index.table.after',
        'admin.leads.index.content.after',
        'admin.leads.index.view_switcher.before',
        'admin.leads.index.view_switcher.pipeline.button.before',
        'admin.leads.index.view_switcher.pipeline.button.after',
        'admin.leads.index.view_switcher.pipeline.content.header.before',
        'admin.leads.index.view_switcher.pipeline.content.header.after',
        'admin.leads.index.view_switcher.pipeline.content.footer.before',
        'admin.leads.index.view_switcher.pipeline.content.footer.after',
        'admin.leads.index.view_switcher.pipeline.view_type.before',
        'admin.leads.index.view_switcher.pipeline.view_type.after',
        'admin.leads.index.view_switcher.after',
        'admin.components.datagrid.column_settings.before',
        'admin.components.datagrid.column_settings.after',
    ];
}

/** Hooks retired with the legacy column-settings dropdown (docs/design/twenty-hook-exceptions.md). */
function rebuiltDatagridRetiredHooks(): array
{
    return [
        'admin.components.datagrid.column_settings.dropdown.before',
        'admin.components.datagrid.column_settings.dropdown.after',
        'admin.components.datagrid.column_settings.dropdown.toggle_button.before',
        'admin.components.datagrid.column_settings.dropdown.toggle_button.after',
        'admin.components.datagrid.column_settings.dropdown.content.before',
        'admin.components.datagrid.column_settings.dropdown.content.after',
    ];
}

it('keeps every preserved leads and datagrid hook, and retires only the documented ones', function () {
    $fired = [];

    foreach (array_merge(rebuiltLeadsPreservedHooks(), rebuiltDatagridRetiredHooks()) as $hook) {
        Event::listen($hook, function (ViewRenderEventManager $manager) use ($hook, &$fired) {
            $fired[] = $hook;
            $manager->addTemplate("<!-- hook:{$hook} -->");
        });
    }

    $response = test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get('/admin/leads?view_type=table');

    expect($response->getStatusCode())->toBe(200);

    $markup = $response->getContent();
    $exceptionsDoc = (string) file_get_contents(base_path('docs/design/twenty-hook-exceptions.md'));

    foreach (rebuiltLeadsPreservedHooks() as $hook) {
        expect($fired)->toContain($hook);
        expect($markup)->toContain("<!-- hook:{$hook} -->");
    }

    foreach (rebuiltDatagridRetiredHooks() as $hook) {
        expect($fired)->not->toContain($hook);
        expect($markup)->not->toContain("<!-- hook:{$hook} -->");
        expect($exceptionsDoc)->toContain($hook);
    }
});

it('renders the rebuilt record-table island for the leads table and keeps the legacy renderer for other grids', function () {
    $leads = test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get('/admin/leads?view_type=table');

    expect($leads->getStatusCode())->toBe(200);

    $markup = $leads->getContent();

    expect($markup)->toContain('data-sijilna-island="record-table"');
    expect($markup)->toContain('data-sijilna-island="record-table-export"');
    expect($markup)->toContain('data-datagrid-slot="rightAfter-');
    expect($markup)->not->toContain('v-datagrid-template');

    $persons = test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get('/admin/contacts/persons');

    expect($persons->getStatusCode())->toBe(200);
    expect($persons->getContent())->toContain('data-sijilna-island="record-table"');
    expect($persons->getContent())->not->toContain('v-datagrid-template');

    $legacy = test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get('/admin/settings/tags');

    expect($legacy->getStatusCode())->toBe(200);
    expect($legacy->getContent())->toContain('v-datagrid-template');
});

it('serves the unchanged datagrid JSON payload and honours search, sort and pagination', function () {
    $admin = getDefaultAdmin();

    $response = test()
        ->actingAs($admin, 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
        ->getJson('/admin/leads?pagination[page]=1&pagination[per_page]=5&sort[column]=title&sort[order]=asc');

    expect($response->getStatusCode())->toBe(200);

    $payload = $response->json();

    expect($payload)->toHaveKeys(['id', 'columns', 'actions', 'mass_actions', 'records', 'meta']);
    expect($payload['meta'])->toHaveKeys(['primary_column', 'from', 'to', 'total', 'per_page_options', 'per_page', 'current_page', 'last_page']);
    expect($payload['meta']['per_page'])->toBe(5);
    expect(count($payload['records']))->toBeLessThanOrEqual(5);

    $titleColumn = collect($payload['columns'])->firstWhere('index', 'title');
    expect($titleColumn)->not->toBeNull();
    expect($titleColumn)->toHaveKeys(['label', 'type', 'sortable', 'searchable', 'filterable']);

    $searched = test()
        ->actingAs($admin, 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
        ->getJson('/admin/leads?filters[all][0]='.urlencode('zzzz-no-such-lead'));

    expect($searched->getStatusCode())->toBe(200);
    expect($searched->json('meta.total'))->toBe(0);
    expect($searched->json('records'))->toBe([]);
});
