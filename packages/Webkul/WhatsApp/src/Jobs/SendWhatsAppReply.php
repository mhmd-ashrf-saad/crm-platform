<?php

namespace Webkul\WhatsApp\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;
use Webkul\Email\Repositories\EmailRepository;
use Webkul\User\Models\User;
use Webkul\WhatsApp\Contracts\WhatsAppTransport;
use Webkul\WhatsApp\Repositories\WhatsAppMessageRepository;
use Webkul\WhatsApp\Services\OutboundReplyService;

/**
 * Sends one queued free-form WhatsApp reply through the transport contract.
 *
 * A free-form reply is only allowed inside Meta's 24-hour customer-service
 * window, anchored on the customer's last inbound message. An expired
 * window refuses locally — before any HTTP call — and is recorded as a
 * failed sidecar row with no exception, because it is an expected business
 * refusal, not a job failure. A provider refusal is recorded the same way
 * and then rethrown so the queue still surfaces the failure.
 */
class SendWhatsAppReply implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * One attempt only: a send Meta accepted but whose response was lost
     * cannot be told apart from one Meta never received, so an automatic
     * retry could deliver the same reply twice.
     */
    public int $tries = 1;

    public function __construct(
        public int $actorUserId,
        public int $inboundEmailId,
        public string $waId,
        public string $body
    ) {}

    public function handle(
        WhatsAppTransport $transport,
        WhatsAppMessageRepository $whatsAppMessageRepository,
        OutboundReplyService $outboundReplyService,
        EmailRepository $emailRepository
    ): void {
        $actor = User::find($this->actorUserId);

        $inboundEmail = $emailRepository->find($this->inboundEmailId);

        if ($actor && $inboundEmail) {
            // Scope can change between queueing and sending; the job
            // re-checks rather than trusting the dispatch-time decision.
            $outboundReplyService->assertActorMayReply($actor, $inboundEmail);
        }

        $phoneNumberId = config('whatsapp.phone_number_id')
            ? (string) config('whatsapp.phone_number_id')
            : null;

        $lastInboundAt = $whatsAppMessageRepository->latestInboundAt($this->waId);

        if (! $lastInboundAt || $lastInboundAt->lte(now()->subHours(24))) {
            $whatsAppMessageRepository->recordOutbound([
                'phone_number_id' => $phoneNumberId,
                'wamid' => null,
                'wa_id' => $this->waId,
                'email_id' => $this->inboundEmailId,
                'body' => $this->body,
                'status' => 'failed',
            ]);

            Log::warning('WhatsApp reply refused: the 24-hour customer-service window has expired.', [
                'wa_id' => $this->waId,
                'last_inbound_at' => $lastInboundAt?->toIso8601String(),
            ]);

            return;
        }

        try {
            $wamid = $transport->sendText($this->waId, $this->body);
        } catch (Throwable $exception) {
            $whatsAppMessageRepository->recordOutbound([
                'phone_number_id' => $phoneNumberId,
                'wamid' => null,
                'wa_id' => $this->waId,
                'email_id' => $this->inboundEmailId,
                'body' => $this->body,
                'status' => 'failed',
            ]);

            throw $exception;
        }

        $whatsAppMessageRepository->recordOutbound([
            'phone_number_id' => $phoneNumberId,
            'wamid' => $wamid,
            'wa_id' => $this->waId,
            'email_id' => $this->inboundEmailId,
            'body' => $this->body,
            'status' => 'sent',
        ]);
    }
}
