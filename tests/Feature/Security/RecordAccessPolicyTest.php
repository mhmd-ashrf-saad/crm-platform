<?php

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Webkul\Activity\Models\Activity;
use Webkul\Activity\Models\Participant;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Admin\DataGrids\Activity\ActivityDataGrid;
use Webkul\Admin\DataGrids\Contact\OrganizationDataGrid;
use Webkul\Admin\DataGrids\Contact\PersonDataGrid;
use Webkul\Admin\DataGrids\Lead\LeadDataGrid;
use Webkul\Admin\DataGrids\Quote\QuoteDataGrid;
use Webkul\Admin\DataGrids\Settings\RoleDataGrid;
use Webkul\Admin\DataGrids\Settings\TagDataGrid;
use Webkul\Admin\DataGrids\Settings\UserDataGrid;
use Webkul\Admin\Policies\RecordAccessPolicy;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Contact\Models\Organization;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Quote\Models\Quote;
use Webkul\Tag\Models\Tag;
use Webkul\User\Models\Group;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function recordPolicyUser(string $viewPermission): User
{
    $role = Role::create([
        'name' => 'Record Access Role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the record access policy tests.',
        'permission_type' => 'all',
    ]);

    return User::create([
        'name' => 'Record Access Probe',
        'email' => 'record-access-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => $viewPermission,
    ]);
}

function recordPolicyEmptyScopeUser(): User
{
    return recordPolicyUser('group');
}

function recordPolicyActivity(User $owner, ?User $participant = null): Activity
{
    $activity = Activity::create([
        'title' => 'Record access activity '.bin2hex(random_bytes(4)),
        'type' => 'note',
        'comment' => 'Record access probe',
        'user_id' => $owner->id,
        'is_done' => 0,
    ]);

    if ($participant) {
        Participant::create([
            'activity_id' => $activity->id,
            'user_id' => $participant->id,
        ]);
    }

    return $activity;
}

it('allows the owner of a record through the record access ability', function () {
    $owner = recordPolicyUser('individual');

    $activity = recordPolicyActivity($owner);

    expect(Gate::forUser($owner)->allows(RecordAccessPolicy::ABILITY, [$activity->user_id]))->toBeTrue();

    test()
        ->actingAs($owner, 'user')
        ->delete('/admin/activities/'.$activity->id)
        ->assertOk();

    expect(Activity::find($activity->id))->toBeNull();
});

it('refuses an unrelated user with the existing unauthorized status', function () {
    $owner = recordPolicyUser('individual');
    $outsider = recordPolicyUser('individual');

    $activity = recordPolicyActivity($owner);

    expect(Gate::forUser($outsider)->allows(RecordAccessPolicy::ABILITY, [$activity->user_id]))->toBeFalse();

    test()
        ->actingAs($outsider, 'user')
        ->delete('/admin/activities/'.$activity->id)
        ->assertStatus(401);

    expect(Activity::find($activity->id))->not->toBeNull();
});

it('allows a participant on a record shared with them', function () {
    $owner = recordPolicyUser('global');
    $participant = recordPolicyUser('individual');

    $activity = recordPolicyActivity($owner, $participant);

    test()
        ->actingAs($participant, 'user')
        ->delete('/admin/activities/'.$activity->id)
        ->assertOk();

    expect(Activity::find($activity->id))->toBeNull();
});

it('refuses a user who neither owns nor participates in a shared record', function () {
    $owner = recordPolicyUser('global');
    $participant = recordPolicyUser('individual');
    $bystander = recordPolicyUser('individual');

    $activity = recordPolicyActivity($owner, $participant);

    test()
        ->actingAs($bystander, 'user')
        ->delete('/admin/activities/'.$activity->id)
        ->assertStatus(401);

    expect(Activity::find($activity->id))->not->toBeNull();
});

it('lets a global-scope user act on any record', function () {
    $owner = recordPolicyUser('individual');
    $administrator = recordPolicyUser('global');

    $activity = recordPolicyActivity($owner);

    $policy = app(RecordAccessPolicy::class);

    expect($policy->authorizedUserIds($administrator))->toBeNull()
        ->and($policy->allows($administrator, $activity->user_id))->toBeTrue();

    test()
        ->actingAs($administrator, 'user')
        ->delete('/admin/activities/'.$activity->id)
        ->assertOk();

    expect(Activity::find($activity->id))->toBeNull();
});

it('scopes a group user to the members of their groups', function () {
    $manager = recordPolicyUser('group');
    $teammate = recordPolicyUser('individual');
    $outsider = recordPolicyUser('individual');

    $group = Group::create(['name' => 'Record Access Group '.bin2hex(random_bytes(4))]);

    DB::table('user_groups')->insert([
        ['user_id' => $manager->id, 'group_id' => $group->id],
        ['user_id' => $teammate->id, 'group_id' => $group->id],
    ]);

    $scope = app(RecordAccessPolicy::class)->authorizedUserIds($manager);

    expect($scope)->toEqualCanonicalizing([$manager->id, $teammate->id])
        ->and($scope)->not->toContain($outsider->id);
});

it('keeps records that tie no owner refused unless the caller allows unowned records', function () {
    $user = recordPolicyUser('individual');

    $policy = app(RecordAccessPolicy::class);

    expect($policy->allows($user, null))->toBeFalse()
        ->and($policy->allows($user, []))->toBeFalse()
        ->and($policy->allows($user, null, allowUnowned: true))->toBeTrue()
        ->and($policy->allows($user, [], allowUnowned: true))->toBeTrue();
});

it('treats a request with no signed-in user as no data scope', function () {
    $policy = app(RecordAccessPolicy::class);

    expect($policy->authorizedUserIds())->toBe([])
        ->and($policy->allows(null, 1))->toBeFalse();
});

it('filters a collection down to the authorized records in a mass action', function () {
    $owner = recordPolicyUser('individual');
    $other = recordPolicyUser('individual');

    $own = recordPolicyActivity($owner);
    $foreign = recordPolicyActivity($other);

    $filtered = app(RecordAccessPolicy::class)->filter($owner, collect([$own, $foreign]));

    expect($filtered->pluck('id')->all())->toBe([$own->id]);

    test()
        ->actingAs($owner, 'user')
        ->post('/admin/activities/mass-update', [
            'indices' => [$own->id, $foreign->id],
            'value' => 1,
        ])
        ->assertOk();

    expect($own->fresh()->is_done)->toBe(1)
        ->and($foreign->fresh()->is_done)->toBe(0);
});

it('treats an empty authorized-id scope as deny all rather than global', function () {
    $owner = recordPolicyUser('global');
    $emptyScope = recordPolicyEmptyScopeUser();

    $activity = recordPolicyActivity($owner);

    $policy = app(RecordAccessPolicy::class);

    expect($policy->authorizedUserIds($emptyScope))->toBe([])
        ->and($policy->allows($emptyScope, $activity->user_id))->toBeFalse()
        ->and($policy->filter($emptyScope, collect([$activity]))->all())->toBe([]);

    test()
        ->actingAs($emptyScope, 'user')
        ->delete('/admin/activities/'.$activity->id)
        ->assertStatus(401);

    expect(Activity::find($activity->id))->not->toBeNull();
});

it('returns nothing from scoped searches when the authorized-id scope is empty', function () {
    $owner = recordPolicyUser('global');
    $emptyScope = recordPolicyEmptyScopeUser();

    $person = Person::create([
        'name' => 'Empty Scope Person '.bin2hex(random_bytes(4)),
        'emails' => [['value' => 'empty-scope-'.bin2hex(random_bytes(4)).'@example.invalid', 'label' => 'work']],
        'user_id' => $owner->id,
    ]);

    $pipeline = securityTestPipeline();

    $lead = Lead::create([
        'title' => 'Empty Scope Lead '.bin2hex(random_bytes(4)),
        'user_id' => $owner->id,
        'person_id' => $person->id,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
    ]);

    $quote = Quote::create([
        'subject' => 'Empty Scope Quote '.bin2hex(random_bytes(4)),
        'description' => 'Empty scope quote probe.',
        'user_id' => $owner->id,
        'person_id' => $person->id,
        'sub_total' => 100,
        'grand_total' => 100,
        'expired_at' => now()->addMonth()->toDateString(),
    ]);

    $tag = Tag::create([
        'name' => 'Empty Scope Tag '.bin2hex(random_bytes(4)),
        'user_id' => $owner->id,
    ]);

    test()->actingAs($emptyScope, 'user');

    $leads = test()->get('/admin/leads/search')->assertOk();
    expect(collect($leads->json('data') ?? [])->pluck('id')->map(fn ($id) => (int) $id)->all())
        ->not->toContain($lead->id);

    $persons = test()->get('/admin/contacts/persons/search')->assertOk();
    expect(collect($persons->json('data') ?? [])->pluck('id')->map(fn ($id) => (int) $id)->all())
        ->not->toContain($person->id);

    $quotes = test()->get('/admin/quotes/search')->assertOk();
    expect(collect($quotes->json('data') ?? [])->pluck('id')->map(fn ($id) => (int) $id)->all())
        ->not->toContain($quote->id);

    $tags = test()->get('/admin/settings/tags/search')->assertOk();
    expect(collect($tags->json('data') ?? [])->pluck('id')->map(fn ($id) => (int) $id)->all())
        ->not->toContain($tag->id);

    test()->get(route('admin.leads.view', $lead->id))
        ->assertRedirect(route('admin.leads.index'));

    $kanban = test()->get('/admin/leads/get?pipeline_id='.$pipeline->id)->assertOk();
    $kanbanLeadIds = collect($kanban->json())
        ->flatMap(fn ($stage) => collect($stage['leads']['data'] ?? []))
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->all();

    expect($kanbanLeadIds)->not->toContain($lead->id);
});

it('applies an empty authorized-id scope to every scoped data grid and query', function () {
    $owner = recordPolicyUser('global');
    $emptyScope = recordPolicyEmptyScopeUser();

    $pipeline = securityTestPipeline();

    $organization = Organization::create([
        'name' => 'Empty Scope Org '.bin2hex(random_bytes(4)),
        'user_id' => $owner->id,
    ]);

    $person = Person::create([
        'name' => 'Grid Empty Scope Person '.bin2hex(random_bytes(4)),
        'emails' => [['value' => 'grid-empty-scope-'.bin2hex(random_bytes(4)).'@example.invalid', 'label' => 'work']],
        'organization_id' => $organization->id,
        'user_id' => $owner->id,
    ]);

    $lead = Lead::create([
        'title' => 'Grid Empty Scope Lead '.bin2hex(random_bytes(4)),
        'user_id' => $owner->id,
        'person_id' => $person->id,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
    ]);

    Quote::create([
        'subject' => 'Grid Empty Scope Quote '.bin2hex(random_bytes(4)),
        'description' => 'Grid empty scope quote probe.',
        'user_id' => $owner->id,
        'person_id' => $person->id,
        'sub_total' => 100,
        'grand_total' => 100,
        'expired_at' => now()->addMonth()->toDateString(),
    ]);

    Tag::create([
        'name' => 'Grid Empty Scope Tag '.bin2hex(random_bytes(4)),
        'user_id' => $owner->id,
    ]);

    Activity::create([
        'title' => 'Grid Empty Scope Call '.bin2hex(random_bytes(4)),
        'type' => 'call',
        'comment' => 'Grid empty scope call probe.',
        'schedule_from' => now()->subHour(),
        'schedule_to' => now(),
        'is_done' => 0,
        'user_id' => $owner->id,
    ]);

    $foreignRole = Role::create([
        'name' => 'Grid Empty Scope Role '.bin2hex(random_bytes(4)),
        'description' => 'Owned by the foreign user.',
        'permission_type' => 'all',
        'created_by' => $owner->id,
    ]);

    test()->actingAs($emptyScope, 'user');

    /** @var Builder $leadGridQuery */
    $leadGridQuery = app(LeadDataGrid::class)->prepareQueryBuilder();

    expect($leadGridQuery->get())->toHaveCount(0)
        ->and(app(QuoteDataGrid::class)->prepareQueryBuilder()->get())->toHaveCount(0)
        ->and(app(PersonDataGrid::class)->prepareQueryBuilder()->get())->toHaveCount(0)
        ->and(app(OrganizationDataGrid::class)->prepareQueryBuilder()->get())->toHaveCount(0)
        ->and(app(TagDataGrid::class)->prepareQueryBuilder()->get())->toHaveCount(0)
        ->and(app(ActivityDataGrid::class)->prepareQueryBuilder()->get())->toHaveCount(0)
        ->and(app(UserDataGrid::class)->prepareQueryBuilder()->get())->toHaveCount(0);

    $roleIds = app(RoleDataGrid::class)->prepareQueryBuilder()->get()->pluck('id')->map(fn ($id) => (int) $id)->all();
    expect($roleIds)->toEqual([(int) $emptyScope->role_id])
        ->and($roleIds)->not->toContain($foreignRole->id);

    expect(app(ActivityRepository::class)->getActivities([
        now()->subDay()->toDateTimeString(),
        now()->addDay()->toDateTimeString(),
    ]))->toHaveCount(0);

    expect(app(AttributeRepository::class)->getLookUpOptions('users', ''))->toHaveCount(0);
});
