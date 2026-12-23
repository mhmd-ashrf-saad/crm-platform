<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Activity\Models\Activity;
use Webkul\Activity\Queries\CalendarActivityQuery;
use Webkul\Admin\Queries\DataGrid\ActivityQuery;
use Webkul\Admin\Queries\DataGrid\OrganizationQuery;
use Webkul\Admin\Queries\DataGrid\PersonQuery;
use Webkul\Admin\Queries\DataGrid\QuoteQuery;
use Webkul\Admin\Queries\DataGrid\RoleQuery;
use Webkul\Admin\Queries\DataGrid\TagQuery;
use Webkul\Admin\Queries\DataGrid\UserQuery;
use Webkul\Contact\Models\Organization;
use Webkul\Contact\Models\Person;
use Webkul\Quote\Models\Quote;
use Webkul\Tag\Models\Tag;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

it('denies every scoped row when the acting user has an empty authorized scope', function () {
    $owner = getDefaultAdmin();

    $actorRole = Role::create([
        'name' => 'Empty Scope Role '.uniqid(),
        'description' => 'Test role',
        'permission_type' => 'all',
    ]);

    $foreignRole = Role::create([
        'name' => 'Foreign Scope Role '.uniqid(),
        'description' => 'Test role',
        'permission_type' => 'all',
    ]);

    $actor = User::create([
        'name' => 'Empty Scope User',
        'email' => uniqid().'@example.test',
        'password' => bcrypt('password'),
        'status' => 1,
        'view_permission' => 'group',
        'role_id' => $actorRole->id,
    ]);

    $tag = Tag::create([
        'name' => 'Empty Scope Tag '.uniqid(),
        'user_id' => $owner->id,
    ]);

    $organization = Organization::create([
        'name' => 'Empty Scope Org '.uniqid(),
        'user_id' => $owner->id,
    ]);

    $person = Person::create([
        'name' => 'Empty Scope Person '.uniqid(),
        'emails' => [['value' => uniqid().'@example.test', 'label' => 'work']],
        'organization_id' => $organization->id,
        'user_id' => $owner->id,
    ]);

    $quote = Quote::create([
        'subject' => 'Empty Scope Quote '.uniqid(),
        'user_id' => $owner->id,
        'person_id' => $person->id,
        'sub_total' => 100,
        'grand_total' => 100,
        'expired_at' => now()->addMonth()->toDateString(),
    ]);

    $scheduledAt = now()->addDay()->setTime(10, 0);

    $activity = Activity::create([
        'title' => 'Empty Scope Activity '.uniqid(),
        'type' => 'call',
        'schedule_from' => $scheduledAt,
        'schedule_to' => $scheduledAt->copy()->addHour(),
        'is_done' => 0,
        'user_id' => $owner->id,
    ]);

    test()->actingAs($actor, 'user');

    expect(app(TagQuery::class)->build()->where('tags.id', $tag->id)->get())->toHaveCount(0)
        ->and(app(OrganizationQuery::class)->build()->where('organizations.id', $organization->id)->get())->toHaveCount(0)
        ->and(app(PersonQuery::class)->build(collect())->where('persons.id', $person->id)->get())->toHaveCount(0)
        ->and(app(QuoteQuery::class)->build()->where('quotes.id', $quote->id)->get())->toHaveCount(0)
        ->and(app(ActivityQuery::class)->build()->where('activities.id', $activity->id)->get())->toHaveCount(0)
        ->and(app(UserQuery::class)->build()->where('users.id', $owner->id)->get())->toHaveCount(0);

    $roles = app(RoleQuery::class)->build()->pluck('roles.id')->all();

    expect($roles)->toContain($actorRole->id)
        ->and($roles)->not->toContain($foreignRole->id);

    $calendarIds = app(CalendarActivityQuery::class)
        ->forRange([$scheduledAt->copy()->startOfDay(), $scheduledAt->copy()->endOfDay()])
        ->pluck('id')
        ->all();

    expect($calendarIds)->not->toContain($activity->id);
});
