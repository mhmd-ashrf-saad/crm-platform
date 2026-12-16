<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Installer\Database\Seeders\User\RoleSeeder;
use Webkul\Lead\Models\Lead;
use Webkul\User\Models\Group;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function teamRolesManagerPermissions(): array
{
    return [
        'dashboard',
        'leads', 'leads.create', 'leads.create.quick-create', 'leads.view', 'leads.edit', 'leads.export',
        'quotes', 'quotes.create', 'quotes.create.quick-create', 'quotes.mail', 'quotes.edit', 'quotes.print', 'quotes.export',
        'mail', 'mail.inbox', 'mail.draft', 'mail.outbox', 'mail.sent', 'mail.compose', 'mail.compose.quick-create', 'mail.view', 'mail.edit',
        'activities', 'activities.create', 'activities.edit', 'activities.export',
        'contacts', 'contacts.persons', 'contacts.persons.create', 'contacts.persons.create.quick-create', 'contacts.persons.edit', 'contacts.persons.view', 'contacts.persons.export',
        'contacts.organizations', 'contacts.organizations.create', 'contacts.organizations.create.quick-create', 'contacts.organizations.edit', 'contacts.organizations.export',
        'products', 'products.create', 'products.create.quick-create', 'products.edit', 'products.view', 'products.export',
        'settings', 'settings.other_settings', 'settings.other_settings.tags', 'settings.other_settings.tags.create', 'settings.other_settings.tags.edit',
        'help',
    ];
}

function teamRolesRestrictedPermissions(): array
{
    return [
        'dashboard',
        'leads', 'leads.view',
        'activities',
        'contacts', 'contacts.persons', 'contacts.persons.view', 'contacts.organizations',
        'products', 'products.view',
        'help',
    ];
}

function teamRolesSeededRole(array $permissions): Role
{
    foreach (Role::where('permission_type', 'custom')->get() as $role) {
        $held = $role->permissions ?? [];

        if (count($held) === count($permissions) && ! array_diff($held, $permissions)) {
            return $role;
        }
    }

    $migration = require base_path('packages/Webkul/User/src/Database/Migrations/2026_12_13_000000_seed_manager_and_restricted_roles.php');

    $migration->up();

    foreach (Role::where('permission_type', 'custom')->get() as $role) {
        $held = $role->permissions ?? [];

        if (count($held) === count($permissions) && ! array_diff($held, $permissions)) {
            return $role;
        }
    }

    throw new RuntimeException('The team-roles migration did not seed the expected role.');
}

function teamRolesAdministratorRole(): Role
{
    return Role::where('permission_type', 'all')->first() ?? Role::create([
        'name' => 'Team Roles Administrator '.bin2hex(random_bytes(4)),
        'description' => 'Created by the team roles tests.',
        'permission_type' => 'all',
        'permissions' => null,
    ]);
}

function teamRolesUser(Role $role, string $viewPermission = 'global'): User
{
    return User::create([
        'name' => 'Team Roles Probe',
        'email' => 'team-roles-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => $viewPermission,
    ]);
}

function teamRolesLeadOwnedBy(User $owner): Lead
{
    $pipeline = securityTestPipeline();

    $person = app(PersonRepository::class)->create([
        'name' => 'Team Roles Person '.uniqid(),
        'entity_type' => 'persons',
        'emails' => [['value' => uniqid().'@mail.invalid', 'label' => 'work']],
        'user_id' => $owner->id,
    ]);

    return Lead::create([
        'title' => 'Team Roles Lead '.uniqid(),
        'user_id' => $owner->id,
        'person_id' => $person->id,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
    ]);
}

it('seeds manager and restricted roles with no delete permission and exports only for the manager', function () {
    $manager = teamRolesSeededRole(teamRolesManagerPermissions());

    $restricted = teamRolesSeededRole(teamRolesRestrictedPermissions());

    expect($manager->permissions)->toBe(teamRolesManagerPermissions())
        ->and($restricted->permissions)->toBe(teamRolesRestrictedPermissions())
        ->and(collect($manager->permissions)->filter(fn ($key) => str_ends_with($key, '.delete')))->toBeEmpty()
        ->and(collect($restricted->permissions)->filter(fn ($key) => str_ends_with($key, '.delete')))->toBeEmpty()
        ->and($manager->permissions)->toContain('leads.export', 'quotes.export', 'contacts.persons.export')
        ->and($restricted->permissions)->not->toContain('leads.export');

    $migration = require base_path('packages/Webkul/User/src/Database/Migrations/2026_12_13_000000_seed_manager_and_restricted_roles.php');

    $migration->up();

    expect(Role::where('name', $manager->name)->count())->toBe(1)
        ->and(Role::where('name', $restricted->name)->count())->toBe(1);

    $migration->down();

    expect(Role::where('name', $manager->name)->count())->toBe(0)
        ->and(Role::where('name', $restricted->name)->count())->toBe(0);
});

it('seeds the same three roles on a fresh install', function () {
    // The seeder deletes every user and role before inserting, which a populated shared test
    // database refuses on foreign keys; its permission lists are read instead of running it.
    $defaults = (new ReflectionClass(RoleSeeder::class))->getDefaultProperties();

    expect($defaults['managerPermissions'])->toBe(teamRolesManagerPermissions())
        ->and($defaults['restrictedUserPermissions'])->toBe(teamRolesRestrictedPermissions());
});

it('signs in as administrator, manager and restricted user and renders the dashboard for each', function () {
    securityTestPipeline();

    $users = [
        'administrator' => teamRolesUser(teamRolesAdministratorRole()),
        'manager' => teamRolesUser(teamRolesSeededRole(teamRolesManagerPermissions())),
        'restricted' => teamRolesUser(teamRolesSeededRole(teamRolesRestrictedPermissions())),
    ];

    foreach ($users as $user) {
        test()->post(route('admin.session.store'), [
            'email' => $user->email,
            'password' => 'correct-horse-battery-staple',
        ])->assertRedirect(route('admin.dashboard.index'));

        test()->get(route('admin.dashboard.index'))->assertOk();

        auth()->logout();
    }
});

it('opens the modules each role may see and refuses the ones it may not', function () {
    securityTestPipeline();

    $manager = teamRolesUser(teamRolesSeededRole(teamRolesManagerPermissions()));
    $restricted = teamRolesUser(teamRolesSeededRole(teamRolesRestrictedPermissions()));

    test()->actingAs($manager, 'user')->get(route('admin.leads.create'))->assertOk();
    test()->actingAs($manager, 'user')->get(route('admin.quotes.create'))->assertOk();
    test()->actingAs($manager, 'user')->get(route('admin.mail.index', ['route' => 'inbox']))->assertOk();
    test()->actingAs($manager, 'user')->get(route('admin.settings.roles.index'))->assertStatus(401);
    test()->actingAs($manager, 'user')->get(route('admin.products.index'))->assertOk();

    test()->actingAs($restricted, 'user')->get(route('admin.leads.index'))->assertOk();
    test()->actingAs($restricted, 'user')->get(route('admin.products.index'))->assertOk();
    test()->actingAs($restricted, 'user')->get(route('admin.leads.create'))->assertStatus(401);
    test()->actingAs($restricted, 'user')->get(route('admin.quotes.create'))->assertStatus(401);
    test()->actingAs($restricted, 'user')->get(route('admin.mail.index', ['route' => 'inbox']))->assertStatus(401);
    test()->actingAs($restricted, 'user')->get(route('admin.settings.roles.index'))->assertStatus(401);
});

it('lets only the administrator delete a lead', function () {
    securityTestPipeline();

    $administrator = teamRolesUser(teamRolesAdministratorRole());
    $manager = teamRolesUser(teamRolesSeededRole(teamRolesManagerPermissions()));
    $restricted = teamRolesUser(teamRolesSeededRole(teamRolesRestrictedPermissions()));

    $lead = teamRolesLeadOwnedBy($administrator);

    test()->actingAs($manager, 'user')->deleteJson(route('admin.leads.delete', $lead->id))->assertStatus(401);
    test()->actingAs($restricted, 'user')->deleteJson(route('admin.leads.delete', $lead->id))->assertStatus(401);

    expect(Lead::find($lead->id))->not->toBeNull();

    test()->actingAs($administrator, 'user')->deleteJson(route('admin.leads.delete', $lead->id))->assertOk();

    expect(Lead::find($lead->id))->toBeNull();
});

it('lets the manager export leads and refuses the restricted user', function () {
    securityTestPipeline();

    $manager = teamRolesUser(teamRolesSeededRole(teamRolesManagerPermissions()));
    $restricted = teamRolesUser(teamRolesSeededRole(teamRolesRestrictedPermissions()));

    $export = test()->actingAs($manager, 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get('/admin/leads?export=1&format=csv');

    expect($export->getStatusCode())->toBe(200)
        ->and($export->headers->get('content-type'))->toContain('text/csv');

    $refused = test()->actingAs($restricted, 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get('/admin/leads?export=1&format=csv');

    expect($refused->getStatusCode())->toBe(401);
});

it('holds a restricted user to its own records', function () {
    securityTestPipeline();

    $restricted = teamRolesUser(teamRolesSeededRole(teamRolesRestrictedPermissions()), 'individual');
    $owner = teamRolesUser(teamRolesAdministratorRole());

    $ownLead = teamRolesLeadOwnedBy($restricted);
    $otherLead = teamRolesLeadOwnedBy($owner);

    test()->actingAs($restricted, 'user')->get(route('admin.leads.view', $ownLead->id))->assertOk();
    // The lead view answers an out-of-scope record with a redirect to the listing, never the record.
    test()->actingAs($restricted, 'user')->get(route('admin.leads.view', $otherLead->id))->assertRedirect(route('admin.leads.index'));
});

it('holds a group-scoped manager to its group records', function () {
    securityTestPipeline();

    $manager = teamRolesUser(teamRolesSeededRole(teamRolesManagerPermissions()), 'group');
    $colleague = teamRolesUser(teamRolesAdministratorRole());
    $outsider = teamRolesUser(teamRolesAdministratorRole());

    $group = Group::create(['name' => 'Sales Team '.bin2hex(random_bytes(4))]);

    DB::table('user_groups')->insert([
        ['user_id' => $manager->id, 'group_id' => $group->id],
        ['user_id' => $colleague->id, 'group_id' => $group->id],
    ]);

    $teamLead = teamRolesLeadOwnedBy($colleague);
    $outsiderLead = teamRolesLeadOwnedBy($outsider);

    test()->actingAs($manager, 'user')->get(route('admin.leads.view', $teamLead->id))->assertOk();
    // The lead view answers an out-of-scope record with a redirect to the listing, never the record.
    test()->actingAs($manager, 'user')->get(route('admin.leads.view', $outsiderLead->id))->assertRedirect(route('admin.leads.index'));
});

it('documents every seeded permission in the roles and permissions matrix', function () {
    $matrix = file_get_contents(base_path('docs/ops/roles-and-permissions.md'));

    expect($matrix)->toContain('Administrator', 'Manager', 'Restricted User');

    foreach (array_merge(teamRolesManagerPermissions(), teamRolesRestrictedPermissions()) as $permission) {
        expect($matrix)->toContain('`'.$permission.'`');
    }
});
