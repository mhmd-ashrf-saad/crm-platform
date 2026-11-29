<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function exportPermissionUser(array $permissions, string $permissionType = 'custom'): User
{
    $role = Role::create([
        'name' => 'Export Permission Role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the export permission tests.',
        'permission_type' => $permissionType,
        'permissions' => $permissionType === 'all' ? null : $permissions,
    ]);

    return User::create([
        'name' => 'Export Permission Probe',
        'email' => 'export-permission-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => 'global',
    ]);
}

function exportRequest(User $user, string $gridUrl)
{
    // Without X-Requested-With the controllers answer HTML, so the export branch is never reached.
    return test()
        ->actingAs($user, 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get($gridUrl.'?export=1&format=csv');
}

dataset('exportGrids', [
    'leads' => ['/admin/leads', 'leads', 'leads.export'],
    'persons' => ['/admin/contacts/persons', 'contacts.persons', 'contacts.persons.export'],
    'organizations' => ['/admin/contacts/organizations', 'contacts.organizations', 'contacts.organizations.export'],
    'quotes' => ['/admin/quotes', 'quotes', 'quotes.export'],
    'products' => ['/admin/products', 'products', 'products.export'],
    'activities' => ['/admin/activities/get', 'activities', 'activities.export'],
]);

it('refuses an export from a role holding the module view key but not its export key', function (
    string $gridUrl,
    string $viewKey,
    string $exportKey
) {
    securityTestPipeline();

    $response = exportRequest(exportPermissionUser([$viewKey]), $gridUrl);

    expect($response->getStatusCode())->toBe(401);
    expect($response->headers->get('content-disposition'))->toBeNull();
    expect($response->headers->get('content-type'))->not->toContain('text/csv');
})->with('exportGrids');

it('serves the export to a role granted the export key', function (
    string $gridUrl,
    string $viewKey,
    string $exportKey
) {
    securityTestPipeline();

    $response = exportRequest(exportPermissionUser([$viewKey, $exportKey]), $gridUrl);

    expect($response->getStatusCode())->toBe(200);
    expect($response->headers->get('content-disposition'))->toContain('attachment');
    expect($response->headers->get('content-type'))->toContain('text/csv');
})->with('exportGrids');

it('does not stop the grid opening for a role refused the export', function (
    string $gridUrl,
    string $viewKey,
    string $exportKey
) {
    securityTestPipeline();

    $grid = test()
        ->actingAs(exportPermissionUser([$viewKey]), 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get($gridUrl);

    expect($grid->getStatusCode())->toBe(200);
})->with('exportGrids');

it('still refuses the grid itself to a role without the module view key', function (
    string $gridUrl,
    string $viewKey,
    string $exportKey
) {
    securityTestPipeline();

    $user = exportPermissionUser([$exportKey]);

    $grid = test()
        ->actingAs($user, 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get($gridUrl);

    expect($grid->getStatusCode())->toBe(401);
    expect(exportRequest($user, $gridUrl)->getStatusCode())->toBe(401);
})->with('exportGrids');

it('leaves the export available to an all role', function (string $gridUrl) {
    securityTestPipeline();

    $response = exportRequest(exportPermissionUser([], 'all'), $gridUrl);

    expect($response->getStatusCode())->toBe(200);
    expect($response->headers->get('content-disposition'))->toContain('attachment');
})->with(['leads' => ['/admin/leads'], 'persons' => ['/admin/contacts/persons']]);

it('leaves a grid that declares no export key exporting without one', function () {
    securityTestPipeline();

    $response = exportRequest(exportPermissionUser(['settings.user.roles']), '/admin/settings/roles');

    expect($response->getStatusCode())->toBe(200);
    expect($response->headers->get('content-disposition'))->toContain('attachment');
});
