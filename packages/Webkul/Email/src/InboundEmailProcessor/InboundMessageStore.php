<?php

namespace Webkul\Email\InboundEmailProcessor;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Webklex\PHPIMAP\Attachment as ImapAttachment;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Email\Helpers\Attachment as HelperAttachment;
use Webkul\Email\Helpers\HtmlFilter;
use Webkul\Email\Repositories\AttachmentRepository;
use Webkul\Email\Repositories\EmailRepository;

class InboundMessageStore
{
    public function __construct(
        protected EmailRepository $emailRepository,
        protected AttachmentRepository $attachmentRepository,
        protected HtmlFilter $htmlFilter,
        protected PersonRepository $personRepository,
    ) {}

    public function store(InboundMessage $message): mixed
    {
        $messageId = is_string($message->messageId) ? trim($message->messageId) : null;

        if ($messageId === null || $messageId === '') {
            Log::warning('[inbound-email] Skipping message without a Message-ID.', [
                'subject' => $message->subject,
                'from' => $message->senderEmail(),
            ]);

            return null;
        }

        if ($existing = $this->emailRepository->findOneByField('message_id', $messageId)) {
            return $existing;
        }

        $matched = $this->resolveThreadMatch($message);

        $root = $matched ? $this->emailRepository->findThreadRoot($matched) : null;

        $personId = $root?->person_id;

        if (! $personId && $senderEmail = $message->senderEmail()) {
            $personId = $this->personRepository->findByEmailAddress($senderEmail)?->id;
        }

        if ($root) {
            $this->emailRepository->update([
                'folders' => array_values(array_unique(array_merge($root->folders ?? [], [$message->folder]))),
                'reference_ids' => array_merge($root->reference_ids ?? [], [$messageId]),
            ], $root->id);
        }

        $data = [
            'from' => $message->from,
            'subject' => $message->subject,
            'name' => $message->name,
            'reply' => $this->htmlFilter->process($message->body, ''),
            'is_read' => (int) $message->isRead,
            'folders' => [$message->folder],
            'reply_to' => $message->to,
            'cc' => $message->cc,
            'bcc' => $message->bcc,
            'source' => 'email',
            'user_type' => 'person',
            'unique_id' => $message->uniqueId ?: $messageId,
            'message_id' => $messageId,
            'reference_ids' => array_values(array_unique(array_merge($this->flattenReferenceIds($message->references), [$messageId]))),
            'parent_id' => $root?->id,
            'person_id' => $personId,
            'lead_id' => $root?->lead_id,
        ];

        if ($message->sender !== null) {
            $data['sender'] = $message->sender;
        }

        if ($message->receivedAt !== null) {
            $data['created_at'] = $message->receivedAt;
        }

        $email = $this->emailRepository->create($data);

        $attachments = $this->attachmentsWithinLimit($message->attachments);

        if ($attachments !== []) {
            $this->attachmentRepository->uploadAttachments($email, [
                'source' => 'email',
                'attachments' => $attachments,
            ]);
        }

        return $email;
    }

    protected function resolveThreadMatch(InboundMessage $message): mixed
    {
        $matched = null;

        foreach ($message->to as $to) {
            if ($matched = $this->emailRepository->findOneWhere(['message_id' => $to])) {
                break;
            }
        }

        if (! $matched && $message->inReplyTo) {
            $matched = $this->emailRepository->findOneWhere(['message_id' => $message->inReplyTo]);

            if (! $matched) {
                $matched = $this->emailRepository->findOneWhere([['reference_ids', 'like', '%'.$this->escapeLike($message->inReplyTo).'%']]);
            }
        }

        if (! $matched) {
            foreach ($this->flattenReferenceIds($message->references) as $reference) {
                if (! is_string($reference) || $reference === '') {
                    continue;
                }

                if ($matched = $this->emailRepository->findOneWhere([['reference_ids', 'like', '%'.$this->escapeLike($reference).'%']])) {
                    break;
                }
            }
        }

        return $matched;
    }

    /**
     * references can arrive nested from an adapter; reference_ids is flat, so
     * flatten any nesting and keep only non-empty strings.
     */
    protected function flattenReferenceIds(mixed $value): array
    {
        if (is_array($value)) {
            $flat = [];

            foreach ($value as $item) {
                $flat = array_merge($flat, $this->flattenReferenceIds($item));
            }

            return $flat;
        }

        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? [] : [$value];
    }

    protected function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    protected function attachmentsWithinLimit(array $attachments): array
    {
        $maxBytes = ((int) config('uploads.mail_attachment_max_kb', 20480)) * 1024;

        return array_values(array_filter($attachments, function ($attachment) use ($maxBytes) {
            $size = $this->attachmentSize($attachment);

            if ($size !== null && $size > $maxBytes) {
                Log::warning('[inbound-email] Skipping oversize attachment.', ['size' => $size, 'limit' => $maxBytes]);

                return false;
            }

            return true;
        }));
    }

    protected function attachmentSize(mixed $attachment): ?int
    {
        if ($attachment instanceof UploadedFile) {
            return $attachment->getSize() ?: null;
        }

        if ($attachment instanceof HelperAttachment) {
            try {
                $content = $attachment->getContent();

                return is_string($content) ? strlen($content) : null;
            } catch (\Throwable) {
                return null;
            }
        }

        if ($attachment instanceof ImapAttachment) {
            try {
                $content = $attachment->content;

                return is_string($content) ? strlen($content) : null;
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
