<?php

namespace Webkul\WhatsApp\Services;

/**
 * Reports which WhatsApp settings are present, by environment key name only.
 *
 * The settings screen renders these booleans; a secret value must never reach
 * a view, a log line, or a support screenshot, so this service exposes no
 * accessor for any value — only whether one is set.
 */
class WhatsAppConfigurationStatus
{
    /**
     * Environment key name => whatsapp config key, for every setting that
     * gates a WhatsApp capability. The two keys with safe defaults
     * (WHATSAPP_DEFAULT_COUNTRY_CODE, WHATSAPP_GRAPH_API_VERSION) are left
     * out: they are always effectively configured.
     */
    protected const KEYS = [
        'WHATSAPP_APP_SECRET' => 'app_secret',
        'WHATSAPP_VERIFY_TOKEN' => 'verify_token',
        'WHATSAPP_PHONE_NUMBER_ID' => 'phone_number_id',
        'WHATSAPP_ACCESS_TOKEN' => 'access_token',
    ];

    /**
     * Map of environment key name to whether a value is configured.
     *
     * @return array<string, bool>
     */
    public function status(): array
    {
        $status = [];

        foreach (self::KEYS as $envName => $configKey) {
            $status[$envName] = ! empty(config('whatsapp.'.$configKey));
        }

        return $status;
    }

    /**
     * Whether Meta callback signatures can be verified and the handshake answered.
     */
    public function inboundConfigured(): bool
    {
        return ! empty(config('whatsapp.app_secret'))
            && ! empty(config('whatsapp.verify_token'));
    }

    /**
     * Whether an outbound reply can be sent through the transport.
     */
    public function outboundConfigured(): bool
    {
        return ! empty(config('whatsapp.access_token'))
            && ! empty(config('whatsapp.phone_number_id'));
    }
}
