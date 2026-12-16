<?php

namespace Webkul\WhatsApp\Services;

use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Webkul\Email\Repositories\EmailRepository;
use Webkul\WhatsApp\Repositories\WhatsAppMessageRepository;

/**
 * Turns verified Meta webhook payloads into inbox rows.
 *
 * Each inbound WhatsApp message becomes an emails-table row (source=whatsapp,
 * message_id=wamid, which is already unique there and so dedups redeliveries)
 * plus a whatsapp_messages sidecar row carrying the transport identifiers.
 */
class InboundMessageProcessor
{
    public function __construct(
        protected EmailRepository $emailRepository,
        protected WhatsAppMessageRepository $whatsAppMessageRepository,
        protected PersonPhoneLinker $personPhoneLinker
    ) {}

    /**
     * @return array{messages: int, statuses: int}
     */
    public function process(array $payload): array
    {
        $counts = ['messages' => 0, 'statuses' => 0];

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? null) !== 'messages') {
                    continue;
                }

                $value = $change['value'] ?? [];

                $phoneNumberId = $value['metadata']['phone_number_id'] ?? null;

                if (! $this->phoneNumberIdIsAccepted($phoneNumberId)) {
                    Log::warning('WhatsApp webhook ignored: phone_number_id does not match the configured number.', [
                        'phone_number_id' => $phoneNumberId,
                    ]);

                    continue;
                }

                $contactNames = $this->contactNamesByWaId($value['contacts'] ?? []);

                foreach ($value['messages'] ?? [] as $message) {
                    if ($this->storeInboundMessage($message, $phoneNumberId, $contactNames)) {
                        $counts['messages']++;
                    }
                }

                foreach ($value['statuses'] ?? [] as $status) {
                    $this->whatsAppMessageRepository->applyStatusAdvance(
                        (string) ($status['id'] ?? ''),
                        (string) ($status['status'] ?? ''),
                        $phoneNumberId ? (string) $phoneNumberId : null,
                        isset($status['recipient_id']) ? (string) $status['recipient_id'] : null
                    );

                    $counts['statuses']++;
                }
            }
        }

        return $counts;
    }

    protected function phoneNumberIdIsAccepted(mixed $phoneNumberId): bool
    {
        $configured = config('whatsapp.phone_number_id');

        if (empty($configured)) {
            return true;
        }

        return (string) $phoneNumberId === (string) $configured;
    }

    /**
     * @return array<string, string|null>
     */
    protected function contactNamesByWaId(array $contacts): array
    {
        $names = [];

        foreach ($contacts as $contact) {
            if (isset($contact['wa_id'])) {
                $names[(string) $contact['wa_id']] = $contact['profile']['name'] ?? null;
            }
        }

        return $names;
    }

    /**
     * Store one inbound message. Returns false when the wamid was already
     * stored, so a redelivered webhook is a no-op rather than a second row.
     */
    protected function storeInboundMessage(array $message, mixed $phoneNumberId, array $contactNames): bool
    {
        $wamid = (string) ($message['id'] ?? '');

        if ($wamid === '') {
            return false;
        }

        if ($this->emailRepository->findOneByField('message_id', $wamid)) {
            return false;
        }

        $waId = isset($message['from']) ? (string) $message['from'] : null;

        $contactName = $waId !== null ? ($contactNames[$waId] ?? null) : null;

        $person = $this->personPhoneLinker->link($waId);

        $type = (string) ($message['type'] ?? 'unknown');

        $body = $this->extractBody($message, $type);

        try {
            DB::transaction(function () use ($wamid, $phoneNumberId, $waId, $contactName, $person, $type, $body, $message) {
                $email = $this->emailRepository->create([
                    'subject' => $contactName ?: $waId,
                    'source' => 'whatsapp',
                    'name' => $contactName,
                    'user_type' => 'person',
                    'is_read' => 0,
                    'folders' => ['inbox'],
                    'from' => $waId,
                    'reply' => nl2br(e($body)),
                    'unique_id' => $wamid,
                    'message_id' => $wamid,
                    'reference_ids' => [$wamid],
                    'person_id' => $person?->id,
                    'created_at' => $this->messageTimestamp($message),
                ]);

                $this->whatsAppMessageRepository->recordInbound([
                    'phone_number_id' => $phoneNumberId ? (string) $phoneNumberId : null,
                    'wamid' => $wamid,
                    'wa_id' => $waId,
                    'email_id' => $email->id,
                    'message_type' => $type,
                    'status' => 'received',
                ]);
            });
        } catch (QueryException) {
            // The emails.message_id unique index (or the sidecar wamid index)
            // rejected a concurrent duplicate delivery. The winner's rows
            // stand; this delivery is a no-op.
            return false;
        }

        return true;
    }

    /**
     * The readable text of a message. Media without a caption stores a bracketed
     * type marker rather than an empty body, and no media URL is fetched or
     * stored here: downloading attachments needs provider credentials and is
     * later-slice work.
     */
    protected function extractBody(array $message, string $type): string
    {
        $body = $message['text']['body']
            ?? $message['interactive']['button_reply']['title']
            ?? $message['interactive']['list_reply']['title']
            ?? $message['image']['caption']
            ?? $message['video']['caption']
            ?? $message['document']['caption']
            ?? $message['button']['text']
            ?? null;

        if (is_string($body) && $body !== '') {
            return $body;
        }

        return $type === 'text' ? '' : "[{$type} message]";
    }

    protected function messageTimestamp(array $message): Carbon
    {
        $timestamp = $message['timestamp'] ?? null;

        if (is_numeric($timestamp)) {
            return Carbon::createFromTimestamp((int) $timestamp);
        }

        return now();
    }
}
