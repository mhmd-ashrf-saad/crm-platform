<?php

namespace Webkul\WhatsApp\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Webkul\WhatsApp\Services\InboundMessageProcessor;
use Webkul\WhatsApp\Services\WebhookSignatureVerifier;

class WebhookController extends BaseController
{
    /**
     * Meta's verification handshake: echo the challenge when the presented
     * verify token matches the configured one.
     */
    public function verify(Request $request, WebhookSignatureVerifier $verifier): Response
    {
        if (! $verifier->isHandshakeConfigured()) {
            return response('WhatsApp webhook is not configured.', 503);
        }

        // PHP turns the dots in Meta's hub.mode / hub.verify_token /
        // hub.challenge query names into underscores before Laravel sees
        // them, so the handshake parameters are read under their parsed names.
        if (! $verifier->handshakeIsValid($request->query('hub_mode'), $request->query('hub_verify_token'))) {
            return response('Forbidden.', 403);
        }

        return response((string) $request->query('hub_challenge', ''), 200);
    }

    /**
     * Inbound webhook receiver.
     *
     * Answers 503 while the app secret is unset (nothing can be verified),
     * 403 on a forged signature, and 200 for every authentic payload —
     * including one with no processable content, since Meta retries on
     * non-200 and a retry cannot fix an unprocessable payload.
     */
    public function handle(Request $request, WebhookSignatureVerifier $verifier, InboundMessageProcessor $processor): Response
    {
        if (! $verifier->isPostConfigured()) {
            return response('WhatsApp webhook is not configured.', 503);
        }

        $rawBody = $request->getContent();

        if (! $verifier->signatureIsValid($rawBody, $request->header('X-Hub-Signature-256'))) {
            $this->logForgedAttempt($request);

            return response('Forbidden.', 403);
        }

        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            Log::warning('WhatsApp webhook ignored: authentic payload was not valid JSON.');

            return response('OK.', 200);
        }

        $processor->process($payload);

        return response('OK.', 200);
    }

    /**
     * Forged-signature attempts are logged at most once a minute per client
     * address, so a scanner cannot turn the log into the flood.
     */
    protected function logForgedAttempt(Request $request): void
    {
        $key = 'whatsapp-webhook-forged:'.$request->ip();

        RateLimiter::attempt($key, 1, function () use ($request) {
            Log::warning('WhatsApp webhook rejected: invalid signature.', [
                'ip' => $request->ip(),
            ]);
        }, 60);
    }
}
