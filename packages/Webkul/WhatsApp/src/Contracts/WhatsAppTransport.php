<?php

namespace Webkul\WhatsApp\Contracts;

/**
 * Provider-agnostic outbound WhatsApp transport.
 *
 * Slice 1 defines the seam only: whether sends go through Meta's Cloud API
 * directly or through a BSP is a later procurement decision, and neither the
 * webhook receiver nor the message store may depend on that choice.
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
