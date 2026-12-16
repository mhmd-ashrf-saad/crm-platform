<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\WhatsApp\Services\WhatsAppConfigurationStatus;

uses(DatabaseTransactions::class);

const WHATSAPP_DUMMY_APP_SECRET = 'dummy-whatsapp-app-secret-value';
const WHATSAPP_DUMMY_VERIFY_TOKEN = 'dummy-whatsapp-verify-token-value';
const WHATSAPP_DUMMY_PHONE_NUMBER_ID = 'dummy-whatsapp-phone-number-id-value';
const WHATSAPP_DUMMY_ACCESS_TOKEN = 'dummy-whatsapp-access-token-value';

function whatsappConfigureAllDummySecrets(): void
{
    config([
        'whatsapp.app_secret' => WHATSAPP_DUMMY_APP_SECRET,
        'whatsapp.verify_token' => WHATSAPP_DUMMY_VERIFY_TOKEN,
        'whatsapp.phone_number_id' => WHATSAPP_DUMMY_PHONE_NUMBER_ID,
        'whatsapp.access_token' => WHATSAPP_DUMMY_ACCESS_TOKEN,
    ]);
}

it('reports each setting as a boolean keyed by environment name, never a value', function () {
    whatsappConfigureAllDummySecrets();

    $status = app(WhatsAppConfigurationStatus::class);

    expect($status->status())->toBe([
        'WHATSAPP_APP_SECRET' => true,
        'WHATSAPP_VERIFY_TOKEN' => true,
        'WHATSAPP_PHONE_NUMBER_ID' => true,
        'WHATSAPP_ACCESS_TOKEN' => true,
    ])
        ->and($status->inboundConfigured())->toBeTrue()
        ->and($status->outboundConfigured())->toBeTrue();
});

it('reports unconfigured capabilities as false without inventing defaults', function () {
    config([
        'whatsapp.app_secret' => null,
        'whatsapp.verify_token' => null,
        'whatsapp.phone_number_id' => null,
        'whatsapp.access_token' => WHATSAPP_DUMMY_ACCESS_TOKEN,
    ]);

    $status = app(WhatsAppConfigurationStatus::class);

    expect($status->status())->toBe([
        'WHATSAPP_APP_SECRET' => false,
        'WHATSAPP_VERIFY_TOKEN' => false,
        'WHATSAPP_PHONE_NUMBER_ID' => false,
        'WHATSAPP_ACCESS_TOKEN' => true,
    ])
        ->and($status->inboundConfigured())->toBeFalse()
        ->and($status->outboundConfigured())->toBeFalse();
});

it('shows key names and configured state on the settings screen but never a secret value', function () {
    whatsappConfigureAllDummySecrets();

    $response = $this->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.whatsapp.index'));

    $response->assertOk()
        ->assertSee('WHATSAPP_APP_SECRET')
        ->assertSee('WHATSAPP_VERIFY_TOKEN')
        ->assertSee('WHATSAPP_PHONE_NUMBER_ID')
        ->assertSee('WHATSAPP_ACCESS_TOKEN')
        ->assertDontSee(WHATSAPP_DUMMY_APP_SECRET)
        ->assertDontSee(WHATSAPP_DUMMY_VERIFY_TOKEN)
        ->assertDontSee(WHATSAPP_DUMMY_PHONE_NUMBER_ID)
        ->assertDontSee(WHATSAPP_DUMMY_ACCESS_TOKEN);
});

it('redirects guests away from the WhatsApp settings screen', function () {
    $response = $this->get(route('admin.settings.whatsapp.index'));

    expect($response->status())->toBe(302);
});
