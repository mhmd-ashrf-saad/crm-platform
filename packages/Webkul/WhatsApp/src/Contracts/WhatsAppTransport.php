<?php

namespace Webkul\WhatsApp\Contracts;

/**
 * Provider-agnostic outbound WhatsApp transport.
 *
 * The recorded primary choice is Meta's Cloud API direct (client-owned
 * number and token, env-only secrets, hardcoded graph.facebook.com host);
 * a BSP would flip only this adapter's binding, never the webhook receiver,
 * the message store, or the reply job. Credentials are operator-supplied
 * per installation, so no implementation detail here may assume a provider
 * is configured.
 */
interface WhatsAppTransport
{
    /**
     * Send a plain text message and return the provider's message id (wamid).
     *
     * @param  string  $waId  Recipient id in international format, digits only.
     */
    public function sendText(string $waId, string $body): string;
}
