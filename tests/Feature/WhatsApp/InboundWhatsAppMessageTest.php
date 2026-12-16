<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Webkul\Contact\Models\Person;
use Webkul\WhatsApp\Models\WhatsAppMessage;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config([
        'whatsapp.app_secret' => 'test-app-secret',
        'whatsapp.verify_token' => 'test-verify-token',
        'whatsapp.phone_number_id' => '1234567890',
    ]);
});

function whatsappPostFixture(string $name, ?callable $tamper = null)
{
    $payload = json_decode(whatsappFixture($name), true);

    if ($tamper) {
        $tamper($payload);
    }

    return whatsappSignedPost(json_encode($payload));
}

function whatsappMakePerson(string $number, string $format = 'national'): Person
{
    $value = $format === 'national' ? $number : '+20'.substr($number, 1);

    return Person::create([
        'name' => 'WhatsApp contact '.uniqid(),
        'emails' => [['value' => uniqid().'@example.invalid', 'label' => 'work']],
        'contact_numbers' => [['value' => $value, 'label' => 'mobile']],
    ]);
}

it('stores an inbound text message as an inbox email plus a sidecar row, linked by exact phone match', function () {
    $person = whatsappMakePerson('010987654321');

    whatsappPostFixture('text_message.json')->assertOk();

    $wamid = 'wamid.HBgMMjAxMDk4NzY1NDMyMRUCABIEEhgSP2V4YW1wbGUtdGV4dA==';

    $this->assertDatabaseHas('emails', [
        'source' => 'whatsapp',
        'message_id' => $wamid,
        'person_id' => $person->id,
    ]);

    $email = DB::table('emails')->where('message_id', $wamid)->first();

    expect($email)->not->toBeNull()
        ->and(json_decode($email->folders, true))->toContain('inbox')
        ->and($email->reply)->toContain('Hello, I would like to ask about my order.');

    $this->assertDatabaseHas('whatsapp_messages', [
        'phone_number_id' => '1234567890',
        'wamid' => $wamid,
        'wa_id' => '2010987654321',
        'email_id' => $email->id,
        'message_type' => 'text',
        'status' => 'received',
    ]);
});

it('leaves the message unlinked when no person carries the number', function () {
    whatsappPostFixture('text_message.json')->assertOk();

    $email = DB::table('emails')->where('source', 'whatsapp')->latest('id')->first();

    expect($email)->not->toBeNull()
        ->and($email->person_id)->toBeNull();
});

it('leaves the message unlinked when two persons carry the same normalized number', function () {
    whatsappMakePerson('010987654321', 'national');
    whatsappMakePerson('010987654321', 'international');

    whatsappPostFixture('text_message.json')->assertOk();

    $email = DB::table('emails')->where('source', 'whatsapp')->latest('id')->first();

    expect($email)->not->toBeNull()
        ->and($email->person_id)->toBeNull();
});

it('dedups a redelivered webhook by wamid', function () {
    whatsappPostFixture('text_message.json')->assertOk();
    whatsappPostFixture('text_message.json')->assertOk();

    expect(DB::table('emails')->where('source', 'whatsapp')->count())->toBe(1)
        ->and(WhatsAppMessage::query()->count())->toBe(1);
});

it('ignores a payload for a different phone_number_id', function () {
    whatsappPostFixture('text_message.json', function (&$payload) {
        $payload['entry'][0]['changes'][0]['value']['metadata']['phone_number_id'] = '9999999999';
    })->assertOk();

    expect(DB::table('emails')->where('source', 'whatsapp')->count())->toBe(0)
        ->and(WhatsAppMessage::query()->count())->toBe(0);
});

it('stores a caption-less image message with a bracketed type marker instead of an empty body', function () {
    whatsappPostFixture('text_message.json', function (&$payload) {
        $message = &$payload['entry'][0]['changes'][0]['value']['messages'][0];

        $message['id'] = 'wamid.image-example-1';
        $message['type'] = 'image';
        unset($message['text']);
        $message['image'] = ['id' => 'media-1', 'mime_type' => 'image/jpeg'];
    })->assertOk();

    $this->assertDatabaseHas('emails', [
        'source' => 'whatsapp',
        'message_id' => 'wamid.image-example-1',
    ]);

    expect(DB::table('emails')->where('message_id', 'wamid.image-example-1')->first()->reply)
        ->toContain('[image message]');
});

it('advances delivery status monotonically and never backward', function () {
    $postStatus = function (string $status) {
        whatsappPostFixture('status_callback.json', function (&$payload) use ($status) {
            $payload['entry'][0]['changes'][0]['value']['statuses'][0]['status'] = $status;
        })->assertOk();
    };

    $postStatus('delivered');

    $this->assertDatabaseHas('whatsapp_messages', [
        'wamid' => 'wamid.outbound-example-1',
        'status' => 'delivered',
    ]);

    $postStatus('read');

    $this->assertDatabaseHas('whatsapp_messages', [
        'wamid' => 'wamid.outbound-example-1',
        'status' => 'read',
    ]);

    $postStatus('delivered');

    $this->assertDatabaseHas('whatsapp_messages', [
        'wamid' => 'wamid.outbound-example-1',
        'status' => 'read',
    ]);

    $postStatus('sent');

    $this->assertDatabaseHas('whatsapp_messages', [
        'wamid' => 'wamid.outbound-example-1',
        'status' => 'read',
    ]);
});
