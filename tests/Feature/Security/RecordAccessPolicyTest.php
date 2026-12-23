<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Webkul\Activity\Models\Activity;
use Webkul\Activity\Models\Participant;
use Webkul\Admin\Policies\RecordAccessPolicy;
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
