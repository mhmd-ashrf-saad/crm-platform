<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function aclRouteKeyUser(array $permissions): User
{
    $role = Role::create([
        'name' => 'ACL Route Key Role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the ACL route key tests.',
        'permission_type' => 'custom',
        'permissions' => $permissions,
    ]);

    return User::create([
        'name' => 'ACL Route Key Probe',
        'email' => 'acl-route-key-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => 'global',
    ]);
}

it('resolves a route to every key that claims it', function () {
    $roles = acl()->getRoles();

    expect($roles['admin.leads.create'])->toBe(['leads.create', 'leads.create.quick-create'])
        ->and($roles['admin.leads.store'])->toBe(['leads.create', 'leads.create.quick-create']);
});

it('keeps the intentional mailbox sharing across the six folder keys', function () {
    expect(acl()->getRoles()['admin.mail.index'])
        ->toBe(['mail', 'mail.inbox', 'mail.draft', 'mail.outbox', 'mail.sent', 'mail.trash']);
});

it('lets a role holding only leads.create open the create form and submit it', function () {
    securityTestPipeline();

    webFormAttributeFor('persons', 'organization_id');

    $user = aclRouteKeyUser(['leads', 'leads.create']);

    $form = test()->actingAs($user, 'user')->get(route('admin.leads.create'));

    expect($form->getStatusCode())->toBe(200);

    $submitted = test()->post(route('admin.leads.store'), ['title' => 'ACL route key probe']);

    expect($submitted->getStatusCode())->toBe(302);
});

it('still refuses the create routes to a role holding neither claiming key', function () {
    securityTestPipeline();

    $user = aclRouteKeyUser(['leads']);

    $form = test()->actingAs($user, 'user')->get(route('admin.leads.create'));
    $submitted = test()->post(route('admin.leads.store'), ['title' => 'Denied']);

    expect($form->getStatusCode())->toBe(401)
        ->and($submitted->getStatusCode())->toBe(401);
});

it('lets a role holding a single mailbox folder key reach the mailbox', function () {
    $user = aclRouteKeyUser(['mail', 'mail.inbox']);

    $mailbox = test()->actingAs($user, 'user')->get(route('admin.mail.index', ['route' => 'inbox']));

    expect($mailbox->getStatusCode())->toBe(200);
});

it('still resolves the mailbox for the folder key that won the last-wins race', function () {
    $user = aclRouteKeyUser(['mail', 'mail.trash']);

    $mailbox = test()->actingAs($user, 'user')->get(route('admin.mail.index', ['route' => 'trash']));

    expect($mailbox->getStatusCode())->toBe(200);
});
