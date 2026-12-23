<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Webkul\Admin\Http\Middleware\EnsureApiUserActive;
use Webkul\Admin\Support\ApiAbilities;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Models\Lead;
use Webkul\User\Models\Group;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function sanctumTokenRole(array $permissions = [], string $permissionType = 'custom'): Role
{
    return Role::create([
        'name' => 'Sanctum Token Role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the Sanctum API token tests.',
        'permission_type' => $permissionType,
        'permissions' => $permissionType === 'all' ? null : $permissions,
    ]);
}

function sanctumTokenUser(array $permissions = [], string $viewPermission = 'global', string $permissionType = 'custom'): User
{
    return User::create([
        'name' => 'Sanctum Token Probe',
        'email' => 'sanctum-token-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => sanctumTokenRole($permissions, $permissionType)->id,
        'view_permission' => $viewPermission,
    ]);
}

function sanctumTokensPermissions(array $extra = []): array
{
    return array_values(array_unique(array_merge([
        'dashboard',
        'settings',
        'settings.user',
        'settings.user.api_tokens',
    ], $extra)));
}

function sanctumTokenLead(User $owner, string $title): Lead
{
    $pipeline = securityTestPipeline();

    $person = app(PersonRepository::class)->create([
        'name' => 'Sanctum Token Person '.uniqid(),
        'entity_type' => 'persons',
        'emails' => [['value' => uniqid().'@mail.invalid', 'label' => 'work']],
        'user_id' => $owner->id,
    ]);

    return Lead::create([
        'title' => $title,
        'user_id' => $owner->id,
        'person_id' => $person->id,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
    ]);
}

function sanctumBearerRequest(string $plainTextToken)
{
    auth()->forgetGuards();

    return test()->withHeaders([
        'Authorization' => 'Bearer '.$plainTextToken,
        'Accept' => 'application/json',
    ]);
}

it('creates a personal access token in settings, shows the plain text once, and revokes it', function () {
    $user = sanctumTokenUser(sanctumTokensPermissions([
        'settings.user.api_tokens.create',
        'settings.user.api_tokens.delete',
    ]));

    test()->actingAs($user, 'user')->get(route('admin.settings.api_tokens.index'))
        ->assertOk()
        ->assertSee(route('admin.settings.api_tokens.create'), false);

    test()->actingAs($user, 'user')->get(route('admin.settings.api_tokens.create'))
        ->assertOk()
        ->assertSee('name="name"', false)
        ->assertSee('name="abilities[]"', false)
        ->assertSee('name="expires_in_days"', false);

    $response = test()->actingAs($user, 'user')->post(route('admin.settings.api_tokens.store'), [
        'name' => 'CRM sync',
        'abilities' => [ApiAbilities::USER_READ, ApiAbilities::LEADS_READ],
        'expires_in_days' => 30,
    ]);

    $response->assertRedirect(route('admin.settings.api_tokens.index'));

    $plainText = session('api_token_plain_text');

    expect($plainText)->toBeString()
        ->and(session('success'))->toBe(trans('admin::app.settings.api_tokens.index.create-success'));

    $stored = PersonalAccessToken::query()->where('name', 'CRM sync')->firstOrFail();

    expect($stored->tokenable_id)->toBe($user->id)
        ->and($stored->abilities)->toBe([ApiAbilities::USER_READ, ApiAbilities::LEADS_READ])
        ->and($stored->token)->not->toBe($plainText)
        ->and(strlen($stored->token))->toBe(64)
        ->and($stored->expires_at?->toDateString())->toBe(now()->addDays(30)->toDateString());

    $index = test()->actingAs($user, 'user')->get(route('admin.settings.api_tokens.index'));

    $index->assertOk()
        ->assertSee('CRM sync')
        ->assertSee($plainText, false)
        ->assertSee('data-testid="api-token-plain-text"', false);

    test()->actingAs($user, 'user')->get(route('admin.settings.api_tokens.index'))
        ->assertOk()
        ->assertDontSee($plainText, false);

    auth()->forgetGuards();

    sanctumBearerRequest($plainText)->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);

    test()->actingAs($user, 'user')
        ->delete(route('admin.settings.api_tokens.destroy', $stored->id))
        ->assertRedirect(route('admin.settings.api_tokens.index'));

    expect(PersonalAccessToken::find($stored->id))->toBeNull();

    sanctumBearerRequest($plainText)->getJson('/api/user')->assertUnauthorized();
});

it('validates the token name, abilities and expiry', function () {
    $user = sanctumTokenUser(sanctumTokensPermissions(['settings.user.api_tokens.create']));

    test()->actingAs($user, 'user')
        ->post(route('admin.settings.api_tokens.store'), [])
        ->assertSessionHasErrors(['name', 'abilities']);

    test()->actingAs($user, 'user')
        ->post(route('admin.settings.api_tokens.store'), [
            'name' => 'Bad ability',
            'abilities' => ['leads.delete'],
        ])
        ->assertSessionHasErrors('abilities.0');

    test()->actingAs($user, 'user')
        ->post(route('admin.settings.api_tokens.store'), [
            'name' => 'Bad expiry',
            'abilities' => [ApiAbilities::USER_READ],
            'expires_in_days' => 7,
        ])
        ->assertSessionHasErrors('expires_in_days');

    expect($user->tokens()->count())->toBe(0);
});

it('revokes only tokens owned by the acting user', function () {
    $user = sanctumTokenUser(sanctumTokensPermissions(['settings.user.api_tokens.delete']));
    $other = sanctumTokenUser(sanctumTokensPermissions());

    $own = $user->createToken('Own token', [ApiAbilities::USER_READ])->accessToken;
    $foreign = $other->createToken('Foreign token', [ApiAbilities::USER_READ])->accessToken;

    test()->actingAs($user, 'user')
        ->delete(route('admin.settings.api_tokens.destroy', $foreign->id))
        ->assertNotFound();

    expect(PersonalAccessToken::find($foreign->id))->not->toBeNull();

    test()->actingAs($user, 'user')
        ->delete(route('admin.settings.api_tokens.destroy', $own->id))
        ->assertRedirect(route('admin.settings.api_tokens.index'));

    expect(PersonalAccessToken::find($own->id))->toBeNull()
        ->and(PersonalAccessToken::find($foreign->id))->not->toBeNull();
});

it('requires the api tokens permissions to open the page, create and revoke', function () {
    $indexOnly = sanctumTokenUser(['dashboard', 'settings', 'settings.user', 'settings.user.api_tokens']);
    $existing = $indexOnly->createToken('Existing token', [ApiAbilities::USER_READ])->accessToken;

    test()->actingAs($indexOnly, 'user')->get(route('admin.settings.api_tokens.index'))
        ->assertOk()
        ->assertDontSee('data-testid="api-tokens.create"', false)
        ->assertDontSee('data-testid="api-token.revoke"', false);

    test()->actingAs($indexOnly, 'user')->get(route('admin.settings.api_tokens.create'))
        ->assertStatus(401);

    test()->actingAs($indexOnly, 'user')
        ->post(route('admin.settings.api_tokens.store'), [
            'name' => 'Denied',
            'abilities' => [ApiAbilities::USER_READ],
        ])
        ->assertStatus(401);

    test()->actingAs($indexOnly, 'user')
        ->delete(route('admin.settings.api_tokens.destroy', $existing->id))
        ->assertStatus(401);

    expect(PersonalAccessToken::find($existing->id))->not->toBeNull();

    $noAccess = sanctumTokenUser(['dashboard']);

    test()->actingAs($noAccess, 'user')->get(route('admin.settings.api_tokens.index'))
        ->assertStatus(401);

    $creator = sanctumTokenUser(sanctumTokensPermissions(['settings.user.api_tokens.create']));

    test()->actingAs($creator, 'user')->get(route('admin.settings.api_tokens.create'))
        ->assertOk();

    test()->actingAs($creator, 'user')
        ->post(route('admin.settings.api_tokens.store'), [
            'name' => 'Created by role',
            'abilities' => [ApiAbilities::USER_READ],
        ])
        ->assertRedirect(route('admin.settings.api_tokens.index'));

    expect($creator->tokens()->where('name', 'Created by role')->exists())->toBeTrue();
});

it('wires the api tokens menu entry and settings card for permitted roles', function () {
    $admin = getDefaultAdmin();

    test()->actingAs($admin, 'user')->get(route('admin.settings.index'))
        ->assertOk()
        ->assertSee(route('admin.settings.api_tokens.index'), false);

    $settings = menu()->getItems('admin')->first(fn ($item) => $item->getKey() === 'settings');
    $userGroup = $settings?->getChildren()->first(fn ($item) => $item->getKey() === 'settings.user');
    $leafKeys = $userGroup?->getChildren()->map(fn ($item) => $item->getKey())->all() ?? [];

    expect($leafKeys)->toContain('settings.user.api_tokens');

    $user = sanctumTokenUser(['dashboard']);

    test()->actingAs($user, 'user')->get(route('admin.dashboard.index'))->assertOk();

    expect(menu()->getItems('admin')->first(fn ($item) => $item->getKey() === 'settings'))->toBeNull();
});

it('rejects unauthenticated API requests with 401', function () {
    test()->getJson('/api/user')->assertUnauthorized();
    test()->getJson('/api/v1/leads')->assertUnauthorized();
    test()->get('/api/user')->assertUnauthorized();
    test()->get('/api/v1/leads')->assertUnauthorized();
});

it('rejects a same-origin admin session cookie without a bearer token', function () {
    $user = sanctumTokenUser([], 'global', 'all');

    test()->actingAs($user, 'user')
        ->withHeaders(['Origin' => 'http://localhost', 'Referer' => 'http://localhost/admin'])
        ->getJson('/api/user')
        ->assertUnauthorized();

    test()->actingAs($user, 'user')
        ->withHeaders(['Origin' => 'http://localhost', 'Referer' => 'http://localhost/admin'])
        ->getJson('/api/v1/leads')
        ->assertUnauthorized();
});

it('rejects a non personal access token in the api active-user middleware', function () {
    $user = sanctumTokenUser([], 'global', 'all')->withAccessToken(new TransientToken);
    $request = Request::create('/api/user');
    $request->setUserResolver(fn () => $user);
    $thrown = null;

    try {
        app(EnsureApiUserActive::class)->handle($request, fn () => response()->json(['ok' => true]));
    } catch (HttpException $exception) {
        $thrown = $exception;
    }

    expect($thrown)->toBeInstanceOf(HttpException::class)
        ->and($thrown->getStatusCode())->toBe(401);
});

it('rate limits authenticated api requests per token', function () {
    Cache::flush();

    $user = sanctumTokenUser([], 'global', 'all');
    $first = $user->createToken('first', [ApiAbilities::USER_READ])->plainTextToken;
    $second = $user->createToken('second', [ApiAbilities::USER_READ])->plainTextToken;

    for ($hit = 1; $hit <= 60; $hit++) {
        expect(sanctumBearerRequest($first)->getJson('/api/user')->getStatusCode())
            ->toBe(200, "hit {$hit} should not be throttled yet");
    }

    sanctumBearerRequest($first)->getJson('/api/user')->assertStatus(429);
    sanctumBearerRequest($second)->getJson('/api/user')->assertOk();
});

it('enforces token abilities on the API endpoints', function () {
    $user = sanctumTokenUser([], 'global', 'all');

    $profileToken = $user->createToken('profile', [ApiAbilities::USER_READ])->plainTextToken;
    $leadsToken = $user->createToken('leads', [ApiAbilities::LEADS_READ])->plainTextToken;
    $bothToken = $user->createToken('both', [
        ApiAbilities::USER_READ,
        ApiAbilities::LEADS_READ,
    ])->plainTextToken;

    sanctumBearerRequest($profileToken)->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email', $user->email);

    sanctumBearerRequest($profileToken)->getJson('/api/v1/leads')->assertForbidden();
    sanctumBearerRequest($leadsToken)->getJson('/api/user')->assertForbidden();

    sanctumBearerRequest($leadsToken)->getJson('/api/v1/leads')
        ->assertOk()
        ->assertJsonStructure(['data']);

    sanctumBearerRequest($bothToken)->getJson('/api/user')->assertOk();
    sanctumBearerRequest($bothToken)->getJson('/api/v1/leads')->assertOk();
});

it('rejects expired tokens, revoked tokens and inactive users', function () {
    $user = sanctumTokenUser([], 'global', 'all');

    $expired = $user->createToken('expired', [ApiAbilities::USER_READ], now()->subMinute())->plainTextToken;
    sanctumBearerRequest($expired)->getJson('/api/user')->assertUnauthorized();

    $live = $user->createToken('live', [ApiAbilities::USER_READ]);
    sanctumBearerRequest($live->plainTextToken)->getJson('/api/user')->assertOk();

    $live->accessToken->delete();
    sanctumBearerRequest($live->plainTextToken)->getJson('/api/user')->assertUnauthorized();

    $inactive = $user->createToken('inactive', [ApiAbilities::USER_READ])->plainTextToken;
    $user->update(['status' => 0]);

    sanctumBearerRequest($inactive)->getJson('/api/user')->assertForbidden();
});

it('scopes the leads endpoint to the user view permission and requires the leads permission', function () {
    $global = sanctumTokenUser(['leads'], 'global');
    $individual = sanctumTokenUser(['leads'], 'individual');
    $groupUser = sanctumTokenUser(['leads'], 'group');
    $teammate = sanctumTokenUser(['leads'], 'individual');
    $outsider = sanctumTokenUser(['leads'], 'individual');
    $withoutLeads = sanctumTokenUser(['dashboard'], 'global');
    $viewOnly = sanctumTokenUser(['leads.view'], 'global');

    $group = Group::create(['name' => 'Sanctum Group '.bin2hex(random_bytes(4))]);

    DB::table('user_groups')->insert([
        ['user_id' => $groupUser->id, 'group_id' => $group->id],
        ['user_id' => $teammate->id, 'group_id' => $group->id],
    ]);

    $globalOtherLead = sanctumTokenLead($outsider, 'Global other lead');
    $individualOtherLead = sanctumTokenLead($outsider, 'Individual other lead');
    $individualOwnLead = sanctumTokenLead($individual, 'Individual own lead');
    $groupLead = sanctumTokenLead($teammate, 'Group lead');
    $outsiderLead = sanctumTokenLead($outsider, 'Outsider lead');

    $globalToken = $global->createToken('global', [ApiAbilities::LEADS_READ])->plainTextToken;
    $globalIds = collect(sanctumBearerRequest($globalToken)->getJson('/api/v1/leads')->assertOk()->json('data'))
        ->pluck('id')->all();

    expect($globalIds)->toContain($globalOtherLead->id, $individualOwnLead->id, $groupLead->id, $outsiderLead->id);

    $individualToken = $individual->createToken('individual', [ApiAbilities::LEADS_READ])->plainTextToken;
    $individualIds = collect(sanctumBearerRequest($individualToken)->getJson('/api/v1/leads')->assertOk()->json('data'))
        ->pluck('id')->all();

    expect($individualIds)->toContain($individualOwnLead->id)
        ->and($individualIds)->not->toContain($individualOtherLead->id, $outsiderLead->id);

    $groupToken = $groupUser->createToken('group', [ApiAbilities::LEADS_READ])->plainTextToken;
    $groupIds = collect(sanctumBearerRequest($groupToken)->getJson('/api/v1/leads')->assertOk()->json('data'))
        ->pluck('id')->all();

    expect($groupIds)->toContain($groupLead->id)
        ->and($groupIds)->not->toContain($outsiderLead->id);

    $noLeadsToken = $withoutLeads->createToken('no-leads', [ApiAbilities::LEADS_READ])->plainTextToken;
    sanctumBearerRequest($noLeadsToken)->getJson('/api/v1/leads')->assertForbidden();

    $viewOnlyToken = $viewOnly->createToken('view-only', [ApiAbilities::LEADS_READ])->plainTextToken;
    sanctumBearerRequest($viewOnlyToken)->getJson('/api/v1/leads')->assertForbidden();
});

it('scopes a group user to their own leads as well as their group members\'', function () {
    $manager = sanctumTokenUser(['leads'], 'group');
    $teammate = sanctumTokenUser(['leads'], 'individual');
    $outsider = sanctumTokenUser(['leads'], 'individual');

    $group = Group::create(['name' => 'Sanctum Group '.bin2hex(random_bytes(4))]);

    DB::table('user_groups')->insert([
        ['user_id' => $manager->id, 'group_id' => $group->id],
        ['user_id' => $teammate->id, 'group_id' => $group->id],
    ]);

    $ownLead = sanctumTokenLead($manager, 'Group manager own lead');
    $teammateLead = sanctumTokenLead($teammate, 'Group manager teammate lead');
    $outsiderLead = sanctumTokenLead($outsider, 'Group manager outsider lead');

    $token = $manager->createToken('group-own', [ApiAbilities::LEADS_READ])->plainTextToken;

    $ids = collect(sanctumBearerRequest($token)->getJson('/api/v1/leads')->assertOk()->json('data'))
        ->pluck('id')
        ->all();

    expect($ids)->toContain($ownLead->id, $teammateLead->id)
        ->and($ids)->not->toContain($outsiderLead->id);
});
