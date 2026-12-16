<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;
use Webkul\WhatsApp\Services\WhatsAppSettingsStatus;

uses(DatabaseTransactions::class);

function whatsappStatusDummyConfig(): array
{
    return [
        'app_secret' => 'dummy-whatsapp-app-secret-value',
        'verify_token' => 'dummy-whatsapp-verify-token-value',
        'phone_number_id' => 'dummy-phone-number-id-value',
        'access_token' => 'dummy-whatsapp-access-token-value',
    ];
}

function whatsappStatusUser(array $permissions): User
{
    $role = Role::create([
        'name' => 'WhatsApp Status Role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the WhatsApp settings status tests.',
        'permission_type' => 'custom',
        'permissions' => $permissions,
    ]);

    return User::create([
        'name' => 'WhatsApp Status Probe',
        'email' => 'whatsapp-status-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => 'global',
    ]);
}

it('shows variable names and configured state without rendering any dummy secret value', function () {
    $dummies = whatsappStatusDummyConfig();

    config(['whatsapp' => $dummies + [
        'default_country_code' => '20',
        'graph_api_version' => 'v22.0',
    ]]);

    $response = $this->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.whatsapp.index'));

    $response->assertOk()
        ->assertSee('WHATSAPP_APP_SECRET')
        ->assertSee('WHATSAPP_VERIFY_TOKEN')
        ->assertSee('WHATSAPP_PHONE_NUMBER_ID')
        ->assertSee('WHATSAPP_ACCESS_TOKEN')
        ->assertSee(trans('admin::app.settings.whatsapp.index.configured'), false);

    foreach ($dummies as $dummy) {
        $response->assertDontSee($dummy, false);
    }

    $response->assertViewHas('inboundConfigured', true)
        ->assertViewHas('outboundConfigured', true);

    expect(app(WhatsAppSettingsStatus::class)->variables())->each
        ->toHaveKeys(['name', 'configured', 'secret'])
        ->and(app(WhatsAppSettingsStatus::class)->variables()[0]['configured'])->toBeTrue();
});

it('reports every variable as not configured when the environment is empty', function () {
    config(['whatsapp' => [
        'app_secret' => '',
        'verify_token' => null,
        'phone_number_id' => '',
        'access_token' => null,
        'default_country_code' => '20',
        'graph_api_version' => 'v22.0',
    ]]);

    $response = $this->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.whatsapp.index'));

    $response->assertOk()
        ->assertSee(trans('admin::app.settings.whatsapp.index.not-configured'), false)
        ->assertViewHas('inboundConfigured', false)
        ->assertViewHas('outboundConfigured', false);

    expect(array_column(app(WhatsAppSettingsStatus::class)->variables(), 'configured'))
        ->each->toBeFalse();
});

it('derives inbound and outbound readiness from the pairs each direction needs', function () {
    config(['whatsapp.app_secret' => 'dummy-app-secret', 'whatsapp.verify_token' => 'dummy-verify-token']);
    config(['whatsapp.access_token' => '', 'whatsapp.phone_number_id' => '']);

    $status = app(WhatsAppSettingsStatus::class);

    expect($status->inboundConfigured())->toBeTrue()
        ->and($status->outboundConfigured())->toBeFalse();

    config(['whatsapp.access_token' => 'dummy-access-token', 'whatsapp.phone_number_id' => '1234567890']);
    config(['whatsapp.verify_token' => '']);

    expect($status->inboundConfigured())->toBeFalse()
        ->and($status->outboundConfigured())->toBeTrue();
});

it('registers the settings menu entry and ACL key for the status screen', function () {
    $menuKeys = collect(config('menu.admin'))->pluck('key')->all();
    $aclKeys = collect(config('acl'))->pluck('key')->all();

    expect($menuKeys)->toContain('settings.other_settings.whatsapp')
        ->and($aclKeys)->toContain('settings.other_settings.whatsapp');
});

it('refuses a user whose role does not hold the WhatsApp settings permission', function () {
    $user = whatsappStatusUser(['dashboard']);

    // The Bouncer refuses with 401, as it does for every ungranted settings route.
    $this->actingAs($user, 'user')
        ->get(route('admin.settings.whatsapp.index'))
        ->assertStatus(401);
});
