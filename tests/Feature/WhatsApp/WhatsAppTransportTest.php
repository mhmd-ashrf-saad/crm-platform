<?php

use Illuminate\Support\Facades\Http;
use Webkul\WhatsApp\Contracts\WhatsAppTransport;
use Webkul\WhatsApp\Services\MetaWhatsAppTransport;

it('sends a text message through the Meta transport and returns the provider message id', function () {
    config([
        'whatsapp.access_token' => 'test-access-token',
        'whatsapp.phone_number_id' => '1234567890',
        'whatsapp.graph_api_version' => 'v22.0',
    ]);

    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'messaging_product' => 'whatsapp',
            'messages' => [['id' => 'wamid.outbound-example-9']],
        ], 200),
    ]);

    $messageId = app(WhatsAppTransport::class)->sendText('2010987654321', 'Hello from the transport test.');

    expect($messageId)->toBe('wamid.outbound-example-9');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://graph.facebook.com/v22.0/1234567890/messages'
            && $request['messaging_product'] === 'whatsapp'
            && $request['to'] === '2010987654321'
            && $request['type'] === 'text'
            && $request['text']['body'] === 'Hello from the transport test.'
            && $request->hasHeader('Authorization', 'Bearer test-access-token');
    });
});

it('fails loudly when the transport is not configured', function () {
    config([
        'whatsapp.access_token' => null,
        'whatsapp.phone_number_id' => null,
    ]);

    app(MetaWhatsAppTransport::class)->sendText('2010987654321', 'Hello.');
})->throws(RuntimeException::class);
