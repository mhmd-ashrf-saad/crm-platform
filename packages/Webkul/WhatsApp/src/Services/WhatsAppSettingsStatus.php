<?php

namespace Webkul\WhatsApp\Services;

/**
 * Configuration presence for the WhatsApp settings screen.
 *
 * Returns variable names and booleans only. A configured value is never
 * carried out of this class, so no caller can render a secret by accident.
 */
class WhatsAppSettingsStatus
{
    /**
     * The environment variables the channel reads, in display order.
     *
     * @return array<int, array{name: string, configured: bool, secret: bool}>
     */
    public function variables(): array
    {
        return [
            [
                'name' => 'WHATSAPP_APP_SECRET',
                'configured' => $this->isConfigured('whatsapp.app_secret'),
                'secret' => true,
            ],
            [
                'name' => 'WHATSAPP_VERIFY_TOKEN',
                'configured' => $this->isConfigured('whatsapp.verify_token'),
                'secret' => true,
            ],
            [
                'name' => 'WHATSAPP_PHONE_NUMBER_ID',
                'configured' => $this->isConfigured('whatsapp.phone_number_id'),
                'secret' => false,
            ],
            [
                'name' => 'WHATSAPP_ACCESS_TOKEN',
                'configured' => $this->isConfigured('whatsapp.access_token'),
                'secret' => true,
            ],
        ];
    }

    /**
     * Inbound needs the app secret for signature checks and the verify
     * token for Meta's handshake; nothing else.
     */
    public function inboundConfigured(): bool
    {
        return $this->isConfigured('whatsapp.app_secret')
            && $this->isConfigured('whatsapp.verify_token');
    }

    /**
     * Outbound needs a send token and the phone number id it sends from.
     */
    public function outboundConfigured(): bool
    {
        return $this->isConfigured('whatsapp.access_token')
            && $this->isConfigured('whatsapp.phone_number_id');
    }

    protected function isConfigured(string $key): bool
    {
        $value = config($key);

        return is_string($value) && trim($value) !== '';
    }
}
