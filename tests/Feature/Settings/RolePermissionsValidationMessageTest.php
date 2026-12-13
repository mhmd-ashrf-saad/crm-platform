<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\User\Models\Role;

uses(DatabaseTransactions::class);

it('refuses a custom role with no permissions in Arabic, naming the field in Arabic', function () {
    app()->setLocale('ar');

    $response = test()->actingAs(getDefaultAdmin(), 'user')->post(route('admin.settings.roles.store'), [
        'name' => 'No Permissions Arabic',
        'description' => 'No permissions at all',
        'permission_type' => 'custom',
    ]);

    $response->assertSessionHasErrors('permissions');

    $message = session('errors')->first('permissions');

    expect($message)
        ->toBe(trans('admin::app.settings.roles.index.permissions-required'))
        ->toBe('حقل الصلاحيات مطلوب عندما يكون نوع الإذن مخصصًا.')
        ->not->toContain('permissions')
        ->not->toContain('permission type')
        ->not->toContain('custom');
});

it('refuses an updated custom role with no permissions in Arabic, naming the field in Arabic', function () {
    app()->setLocale('ar');

    $role = Role::create([
        'name' => 'Has Permissions Arabic '.bin2hex(random_bytes(4)),
        'description' => 'Starts with a permission',
        'permission_type' => 'custom',
        'permissions' => ['dashboard'],
    ]);

    $response = test()->actingAs(getDefaultAdmin(), 'user')->put(route('admin.settings.roles.update', $role->id), [
        'name' => $role->name,
        'description' => $role->description,
        'permission_type' => 'custom',
    ]);

    $response->assertSessionHasErrors('permissions');

    $message = session('errors')->first('permissions');

    expect($message)
        ->toBe(trans('admin::app.settings.roles.index.permissions-required'))
        ->toBe('حقل الصلاحيات مطلوب عندما يكون نوع الإذن مخصصًا.')
        ->not->toContain('permissions')
        ->not->toContain('permission type')
        ->not->toContain('custom');
});

it('creates a custom role holding only leads.export, with no menu parent', function () {
    $response = test()->actingAs(getDefaultAdmin(), 'user')->post(route('admin.settings.roles.store'), [
        'name' => 'Export Only',
        'description' => 'Export without the leads menu key',
        'permission_type' => 'custom',
        'permissions' => ['leads.export'],
    ]);

    $response->assertSessionHasNoErrors();

    expect(Role::query()->where('name', 'Export Only')->first()?->permissions)->toBe(['leads.export']);
});
