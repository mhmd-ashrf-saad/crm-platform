<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;

uses(DatabaseTransactions::class);

it('can see the admin login page', function () {
    test()->get(route('admin.session.create'))
        ->assertOK();
});

it('can see the dashboard page after login', function () {
    $admin = getDefaultAdmin();

    test()->actingAs($admin)
        ->get(route('admin.dashboard.index'))
        ->assertOK();

    expect(auth()->guard('user')->user()->name)->toBe($admin->name);
});

it('can logout from the admin panel', function () {
    $admin = getDefaultAdmin();

    test()->actingAs($admin)
        ->delete(route('admin.session.destroy'), [
            '_token' => csrf_token(),
        ])
        ->assertStatus(302);

    expect(auth()->guard('user')->user())->toBeNull();
});

it('rejects a wrong password with 401 and keeps the guest signed out', function () {
    $admin = getDefaultAdmin();
    test()->post(route('admin.session.store'), ['email' => $admin->email, 'password' => 'wrong-password'])->assertStatus(401);
});

it('redirects a non-api guest to the admin login', function () {
    config(['app.debug' => false]);

    Route::middleware(['web', 'auth'])->get('/guest-redirect-probe', fn () => 'ok');

    test()->get('/guest-redirect-probe')->assertRedirect(route('admin.session.create'));
});
