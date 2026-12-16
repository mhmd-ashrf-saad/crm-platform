<?php

namespace Webkul\WhatsApp\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Webkul\WhatsApp\Contracts\WhatsAppTransport;

/**
 * Direct Meta Cloud API transport behind the provider-agnostic contract.
 *
 * A BSP transport can replace this binding without touching the webhook
 * receiver or the message store. It fails loudly when unconfigured rather
 * than posting without a token.
 */
class MetaWhatsAppTransport implements WhatsAppTransport
{
    public function sendText(string $waId, string $body): string
    {
        $accessToken = config('whatsapp.access_token');

        $phoneNumberId = config('whatsapp.phone_number_id');

        if (empty($accessToken) || empty($phoneNumberId)) {
            throw new RuntimeException('WhatsApp transport is not configured: WHATSAPP_ACCESS_TOKEN and WHATSAPP_PHONE_NUMBER_ID are required.');
        }

        $version = (string) (config('whatsapp.graph_api_version') ?: 'v22.0');

        $response = Http::withToken((string) $accessToken)
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $waId,
                'type' => 'text',
                'text' => ['body' => $body],
            ]);

        if ($response->failed()) {
            throw new RuntimeException("WhatsApp send failed with status {$response->status()}.");
        }

        $messageId = $response->json('messages.0.id');

        if (! is_string($messageId) || $messageId === '') {
            throw new RuntimeException('WhatsApp send failed: the provider response carried no message id.');
        }

        return $messageId;
    }
}
