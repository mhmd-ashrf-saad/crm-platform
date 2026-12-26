<?php

namespace Webkul\WhatsApp\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Webkul\Admin\Policies\RecordAccessPolicy;
use Webkul\Email\Models\Email;
use Webkul\Email\Repositories\EmailRepository;
use Webkul\User\Models\User;
use Webkul\WhatsApp\Jobs\SendWhatsAppReply;
use Webkul\WhatsApp\Repositories\WhatsAppMessageRepository;

/**
 * Entry point for free-form WhatsApp replies to an inbound conversation.
 *
 * The reply is queued, never sent inline: the queued job re-checks the
 * 24-hour customer-service window at send time, because the queue wait
 * itself can carry a reply past the window's edge.
 *
 * Data scope mirrors the mail screens: a conversation linked to a lead or
 * person is writable only by users whose view scope covers that owner,
 * while an unlinked conversation belongs to the shared mailbox and stays
 * writable by anyone with mail access. The check runs against the named
 * actor, not whoever happens to be authenticated, because the queued job
 * runs later with no session at all.
 */
class OutboundReplyService
{
    public function __construct(
        protected EmailRepository $emailRepository,
        protected WhatsAppMessageRepository $whatsAppMessageRepository
    ) {}

    /**
     * Queue a reply to the WhatsApp conversation stored as $inboundEmailId.
     *
     * @throws AuthorizationException when the actor's data scope excludes the conversation's owner (HTTP 403).
     */
    public function queueReply(User $actor, int $inboundEmailId, string $body): void
    {
        $email = $this->emailRepository->findOrFail($inboundEmailId);

        $this->assertActorMayReply($actor, $email);

        $waId = $this->recipientWaId($email);

        if (! $waId) {
            throw new AuthorizationException('This WhatsApp conversation has no recipient number to reply to.');
        }

        SendWhatsAppReply::dispatch($actor->id, $email->id, $waId, $body);
    }

    /**
     * Deny when the conversation is owned by a lead/person outside the
     * actor's data scope. Unlinked conversations have no owner and pass,
     * matching the mail read and write paths.
     *
     * @throws AuthorizationException
     */
    public function assertActorMayReply(User $actor, Email $email): void
    {
        $ownerIds = array_values(array_filter([
            $email->lead?->user_id,
            $email->person?->user_id,
        ]));

        if (! $ownerIds) {
            return;
        }

        if (! app(RecordAccessPolicy::class)->allows($actor, $ownerIds)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    /**
     * The recipient number for a conversation: the sidecar wa_id when one is
     * stored, falling back to the inbox row's from value.
     */
    public function recipientWaId(Email $email): ?string
    {
        $sidecar = $this->whatsAppMessageRepository->findOneByField('email_id', $email->id);

        if ($sidecar?->wa_id) {
            return (string) $sidecar->wa_id;
        }

        $from = is_array($email->from) ? ($email->from[0] ?? null) : $email->from;

        return $from ? (string) $from : null;
    }
}
