<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function menuHierarchyRole(array $permissions): Role
{
    return Role::create([
        'name' => 'Menu Hierarchy Role '.bin2hex(random_bytes(4)),
        'description' => 'Holds a menu leaf whose parent is not granted.',
        'permission_type' => 'custom',
        'permissions' => $permissions,
    ]);
}

function menuHierarchyUser(array $permissions): User
{
    return User::create([
        'name' => 'Menu Hierarchy Probe',
        'email' => 'menu-hierarchy-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => menuHierarchyRole($permissions)->id,
        'view_permission' => 'global',
    ]);
}

it('logs in and renders the admin for a role holding a menu leaf without its parent', function () {
    securityTestPipeline();

    $user = menuHierarchyUser(['dashboard', 'mail.inbox']);

    $login = test()->post(route('admin.session.store'), [
        'email' => $user->email,
        'password' => 'correct-horse-battery-staple',
    ]);

    expect($login->getStatusCode())->toBe(302);

    $dashboard = test()->get(route('admin.dashboard.index'));

    $dashboard->assertOk()
        ->assertSee(trans('admin::app.layouts.mail.inbox'), false);

    $keys = menu()->getItems('admin')->map(fn ($item) => $item->getKey())->all();

    expect($keys)->toBe(['dashboard', 'mail.inbox']);
});

it('renders a nested menu leaf whose every ancestor was filtered away', function () {
    securityTestPipeline();

    $user = menuHierarchyUser(['dashboard', 'settings.user.roles']);

    test()->actingAs($user, 'user')->get(route('admin.dashboard.index'))
        ->assertOk()
        ->assertSee(trans('admin::app.layouts.roles'), false);

    $keys = menu()->getItems('admin')->map(fn ($item) => $item->getKey())->all();

    expect($keys)->toBe(['dashboard', 'settings.user.roles']);
});

it('keeps a granted parent and its child rendered as one submenu', function () {
    securityTestPipeline();

    $user = menuHierarchyUser(['dashboard', 'settings', 'settings.user', 'settings.user.roles']);

    test()->actingAs($user, 'user')->get(route('admin.dashboard.index'))->assertOk();

    $items = menu()->getItems('admin');

    $settings = $items->first(fn ($item) => $item->getKey() === 'settings');

    expect($items->map(fn ($item) => $item->getKey())->all())->toBe(['dashboard', 'settings'])
        ->and($settings->getChildren()->map(fn ($item) => $item->getKey())->all())->toBe(['settings.user'])
        ->and($settings->getChildren()->first()->getChildren()->map(fn ($item) => $item->getKey())->all())
        ->toBe(['settings.user.roles']);
});

it('refuses to create a custom role that grants a menu leaf without its parent', function () {
    $response = test()->actingAs(getDefaultAdmin(), 'user')->post(route('admin.settings.roles.store'), [
        'name' => 'Leaf Without Parent',
        'description' => 'Leaf without parent',
        'permission_type' => 'custom',
        'permissions' => ['dashboard', 'mail.inbox'],
    ]);

    $response->assertSessionHasErrors('permissions');

    expect(session('errors')->first('permissions'))
        ->toBe(trans('admin::app.settings.roles.index.parent-permission-required', ['permission' => trans('admin::app.layouts.mail.title')]))
        ->and(Role::query()->where('name', 'Leaf Without Parent')->exists())->toBeFalse();
});

it('refuses to update a custom role so that it grants a menu leaf without its parent', function () {
    $role = menuHierarchyRole(['dashboard']);

    $response = test()->actingAs(getDefaultAdmin(), 'user')->put(route('admin.settings.roles.update', $role->id), [
        'name' => $role->name,
        'description' => $role->description,
        'permission_type' => 'custom',
        'permissions' => ['dashboard', 'mail.inbox'],
    ]);

    $response->assertSessionHasErrors('permissions');

    expect(session('errors')->first('permissions'))
        ->toBe(trans('admin::app.settings.roles.index.parent-permission-required', ['permission' => trans('admin::app.layouts.mail.title')]))
        ->and($role->fresh()->permissions)->toBe(['dashboard']);
});

it('does not refuse a custom role that grants an ACL-only permission with no menu key', function () {
    $response = test()->actingAs(getDefaultAdmin(), 'user')->post(route('admin.settings.roles.store'), [
        'name' => 'ACL Only',
        'description' => 'ACL only',
        'permission_type' => 'custom',
        'permissions' => ['leads.create'],
    ]);

    $response->assertSessionHasNoErrors();

    expect(Role::query()->where('name', 'ACL Only')->first()?->permissions)->toBe(['leads.create']);
});

it('does not refuse a custom role that grants several ACL-only permissions with no menu key', function () {
    $response = test()->actingAs(getDefaultAdmin(), 'user')->post(route('admin.settings.roles.store'), [
        'name' => 'ACL Only Deep',
        'description' => 'ACL only deep',
        'permission_type' => 'custom',
        'permissions' => ['leads.create', 'leads.edit', 'leads.delete'],
    ]);

    $response->assertSessionHasNoErrors();

    expect(Role::query()->where('name', 'ACL Only Deep')->first()?->permissions)
        ->toBe(['leads.create', 'leads.edit', 'leads.delete']);
});

it('refuses a nested menu leaf and names every missing menu ancestor', function () {
    $response = test()->actingAs(getDefaultAdmin(), 'user')->post(route('admin.settings.roles.store'), [
        'name' => 'Nested Leaf Without Parent',
        'description' => 'Nested leaf without parent',
        'permission_type' => 'custom',
        'permissions' => ['dashboard', 'settings.user.roles'],
    ]);

    $response->assertSessionHasErrors('permissions');

    expect(session('errors')->first('permissions'))
        ->toBe(trans('admin::app.settings.roles.index.parent-permission-required', ['permission' => trans('admin::app.layouts.user').', '.trans('admin::app.layouts.settings')]))
        ->and(Role::query()->where('name', 'Nested Leaf Without Parent')->exists())->toBeFalse();
});

it('still creates a custom role that grants a parent together with its child', function () {
    $response = test()->actingAs(getDefaultAdmin(), 'user')->post(route('admin.settings.roles.store'), [
        'name' => 'Parent And Child',
        'description' => 'Parent and child',
        'permission_type' => 'custom',
        'permissions' => ['dashboard', 'mail', 'mail.inbox'],
    ]);

    $response->assertSessionHasNoErrors();

    expect(Role::query()->where('name', 'Parent And Child')->first()?->permissions)
        ->toBe(['dashboard', 'mail', 'mail.inbox']);
});
