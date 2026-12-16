<?php

namespace Webkul\WhatsApp\Services;

class WebhookSignatureVerifier
{
    /**
     * Whether POST verification can run at all. Without an app secret there is
     * no way to tell a genuine Meta payload from a forged one, so the webhook
     * must refuse rather than trust.
     */
    public function isPostConfigured(): bool
    {
        return ! empty(config('whatsapp.app_secret'));
    }

    public function isHandshakeConfigured(): bool
    {
        return ! empty(config('whatsapp.verify_token'));
    }

    /**
     * Verify the X-Hub-Signature-256 header over the raw request body.
     */
    public function signatureIsValid(string $rawBody, ?string $signatureHeader): bool
    {
        if ($signatureHeader === null || $signatureHeader === '') {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $rawBody, (string) config('whatsapp.app_secret'));

        return hash_equals($expected, $signatureHeader);
    }

    public function handshakeIsValid(?string $mode, ?string $token): bool
    {
        if ($mode !== 'subscribe') {
            return false;
        }

        return hash_equals((string) config('whatsapp.verify_token'), (string) $token);
    }
}
