<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Admin\DataGrids\Contact\PersonDataGrid;
use Webkul\Admin\DataGrids\Lead\LeadDataGrid;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

// The key comes from the grid itself, so the blade and the server cannot drift apart.

function exportControlUser(array $permissions, string $permissionType = 'custom'): User
{
    $role = Role::create([
        'name' => 'Export Control Role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the export control permission tests.',
        'permission_type' => $permissionType,
        'permissions' => $permissionType === 'all' ? null : $permissions,
    ]);

    return User::create([
        'name' => 'Export Control Probe',
        'email' => 'export-control-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => 'global',
    ]);
}

function exportControlMarkup(User $user, string $url): string
{
    $response = test()
        ->actingAs($user, 'user')
        ->get($url);

    expect($response->getStatusCode())->toBe(200);

    return $response->getContent();
}

dataset('exportControls', [
    'leads' => ['/admin/leads?view_type=table', 'leads', LeadDataGrid::class],
    'persons' => ['/admin/contacts/persons', 'contacts.persons', PersonDataGrid::class],
]);

it('hides the export control from a role without the export permission', function (
    string $url,
    string $viewKey,
    string $grid
) {
    securityTestPipeline();

    $exportKey = app($grid)->getExportPermissionKey();

    expect($exportKey)->not->toBeNull();

    $markup = exportControlMarkup(exportControlUser([$viewKey]), $url);

    expect($markup)->not->toContain('<v-datagrid-export');
})->with('exportControls');

it('draws the export control for a role holding the export permission', function (
    string $url,
    string $viewKey,
    string $grid
) {
    securityTestPipeline();

    $exportKey = app($grid)->getExportPermissionKey();

    $markup = exportControlMarkup(exportControlUser([$viewKey, $exportKey]), $url);

    expect($markup)->toContain('<v-datagrid-export');
})->with('exportControls');

it('draws the export control for an all role', function (string $url) {
    securityTestPipeline();

    $markup = exportControlMarkup(exportControlUser([], 'all'), $url);

    expect($markup)->toContain('<v-datagrid-export');
})->with([
    'leads' => ['/admin/leads?view_type=table'],
    'persons' => ['/admin/contacts/persons'],
]);
