<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Webkul\User\Models\Group;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

it('finds a user in the lookup by email when two accounts share a display name', function () {
    $admin = getDefaultAdmin();

    $suffix = uniqid();
    $email = "lookup-email-{$suffix}@example.test";

    $duplicate = User::create([
        'name' => $admin->name,
        'email' => $email,
        'password' => bcrypt('password'),
        'role_id' => $admin->role_id,
        'status' => 1,
    ]);

    $byName = test()->actingAs($admin, 'user')
        ->getJson('/admin/settings/attributes/lookup/users?query='.urlencode($admin->name))
        ->assertOk()
        ->json();

    expect(collect($byName)->pluck('id'))
        ->toContain($admin->id, $duplicate->id);

    $byEmail = test()->actingAs($admin, 'user')
        ->getJson('/admin/settings/attributes/lookup/users?query='.urlencode($email))
        ->assertOk()
        ->json();

    expect($byEmail)->toHaveCount(1)
        ->and($byEmail[0]['id'])->toBe($duplicate->id)
        ->and($byEmail[0]['name'])->toBe($admin->name);
});

it('limits group-scoped email lookup to authorized users without leaking same-named outsiders', function () {
    $admin = getDefaultAdmin();

    $suffix = uniqid();
    $sharedName = "Lookup Shared {$suffix}";
    $authorizedEmail = "lookup-authorized-{$suffix}@example.test";

    $manager = User::create([
        'name' => "Lookup Manager {$suffix}",
        'email' => "lookup-manager-{$suffix}@example.test",
        'password' => bcrypt('password'),
        'role_id' => $admin->role_id,
        'status' => 1,
        'view_permission' => 'group',
    ]);

    $authorized = User::create([
        'name' => $sharedName,
        'email' => $authorizedEmail,
        'password' => bcrypt('password'),
        'role_id' => $admin->role_id,
        'status' => 1,
    ]);

    $outsider = User::create([
        'name' => $sharedName,
        'email' => "lookup-outsider-{$suffix}@example.test",
        'password' => bcrypt('password'),
        'role_id' => $admin->role_id,
        'status' => 1,
    ]);

    $group = Group::create(['name' => "Lookup Group {$suffix}"]);

    DB::table('user_groups')->insert([
        ['user_id' => $manager->id, 'group_id' => $group->id],
        ['user_id' => $authorized->id, 'group_id' => $group->id],
    ]);

    $byEmail = test()->actingAs($manager, 'user')
        ->getJson('/admin/settings/attributes/lookup/users?query='.urlencode($authorizedEmail))
        ->assertOk()
        ->json();

    expect($byEmail)->toHaveCount(1)
        ->and($byEmail[0]['id'])->toBe($authorized->id)
        ->and($byEmail[0]['name'])->toBe($sharedName);

    $byName = test()->actingAs($manager, 'user')
        ->getJson('/admin/settings/attributes/lookup/users?query='.urlencode($sharedName))
        ->assertOk()
        ->json();

    expect(collect($byName)->pluck('id'))
        ->toContain($authorized->id)
        ->not->toContain($outsider->id);
});
