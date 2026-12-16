<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Webkul\WhatsApp\Models\WhatsAppMessage;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config([
        'whatsapp.app_secret' => 'test-app-secret',
        'whatsapp.verify_token' => 'test-verify-token',
        'whatsapp.phone_number_id' => '1234567890',
    ]);
});

function whatsappFixture(string $name): string
{
    $path = base_path('tests/Feature/WhatsApp/fixtures/'.$name);

    return file_get_contents($path);
}

function whatsappSignedPost(string $rawBody, string $secret = 'test-app-secret')
{
    return test()->call(
        'POST',
        route('whatsapp.webhook.handle'),
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $rawBody, $secret),
        ],
        $rawBody
    );
}

it('echoes the challenge on a valid GET handshake', function () {
    $this->get(route('whatsapp.webhook.verify', [
        'hub.mode' => 'subscribe',
        'hub.verify_token' => 'test-verify-token',
        'hub.challenge' => 'challenge-123',
    ]))
        ->assertOk()
        ->assertSee('challenge-123', false);
});

it('refuses a GET handshake with a wrong verify token', function () {
    $this->get(route('whatsapp.webhook.verify', [
        'hub.mode' => 'subscribe',
        'hub.verify_token' => 'not-the-token',
        'hub.challenge' => 'challenge-123',
    ]))->assertForbidden();
});

it('answers 503 on the GET handshake when no verify token is configured', function () {
    config(['whatsapp.verify_token' => null]);

    $this->get(route('whatsapp.webhook.verify', [
        'hub.mode' => 'subscribe',
        'hub.verify_token' => 'anything',
        'hub.challenge' => 'challenge-123',
    ]))->assertStatus(503);
});

it('accepts a POST whose signature matches the raw body', function () {
    whatsappSignedPost(whatsappFixture('text_message.json'))
        ->assertOk();
});

it('rejects a POST signed with the wrong secret and stores nothing', function () {
    $wamid = 'wamid.HBgMMjAxMDk4NzY1NDMyMRUCABIEEhgSP2V4YW1wbGUtdGV4dA==';

    whatsappSignedPost(whatsappFixture('text_message.json'), 'a-different-secret')
        ->assertForbidden();

    expect(DB::table('emails')->where('message_id', $wamid)->count())->toBe(0)
        ->and(WhatsAppMessage::query()->where('wamid', $wamid)->count())->toBe(0);
});

it('rejects a POST with no signature header', function () {
    $this->call('POST', route('whatsapp.webhook.handle'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
    ], whatsappFixture('text_message.json'))
        ->assertForbidden();
});

it('rejects a body tampered with after signing', function () {
    $payload = json_decode(whatsappFixture('text_message.json'), true);

    $signature = 'sha256='.hash_hmac('sha256', json_encode($payload), 'test-app-secret');

    $payload['entry'][0]['changes'][0]['value']['messages'][0]['text']['body'] = 'Forged body.';

    $this->call('POST', route('whatsapp.webhook.handle'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $signature,
    ], json_encode($payload))
        ->assertForbidden();
});

it('answers 503 on POST when no app secret is configured', function () {
    config(['whatsapp.app_secret' => null]);

    whatsappSignedPost(whatsappFixture('text_message.json'))
        ->assertStatus(503);
});

it('answers 200 without storing anything for an authentic but non-JSON body', function () {
    whatsappSignedPost('this is not json')
        ->assertOk();

    expect(WhatsAppMessage::query()->count())->toBe(0);
});
