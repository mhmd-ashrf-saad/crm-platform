<?php

namespace Webkul\Email\InboundEmailProcessor;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Webklex\PHPIMAP\Attachment as ImapAttachment;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Email\Helpers\Attachment as HelperAttachment;
use Webkul\Email\Helpers\HtmlFilter;
use Webkul\Email\Repositories\AttachmentRepository;
use Webkul\Email\Repositories\EmailRepository;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\TypeRepository;
use Webkul\User\Repositories\UserRepository;

class InboundMessageStore
{
    public function __construct(
        protected EmailRepository $emailRepository,
        protected AttachmentRepository $attachmentRepository,
        protected HtmlFilter $htmlFilter,
        protected PersonRepository $personRepository,
        protected LeadRepository $leadRepository,
        protected PipelineRepository $pipelineRepository,
        protected SourceRepository $sourceRepository,
        protected TypeRepository $typeRepository,
        protected UserRepository $userRepository,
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

        $leadId = $root?->lead_id;

        if (! $personId && $senderEmail = $message->senderEmail()) {
            $personId = $this->personRepository->findByEmailAddress($senderEmail)?->id;
        }

        if (! $personId && ! $leadId && $senderEmail && config('mail-receiver.create_lead_for_unknown_senders')) {
            [$personId, $leadId] = $this->createPersonAndLeadForUnknownSender($message, $senderEmail);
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
            'lead_id' => $leadId,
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

    /**
     * Create the person and lead an unknown sender's first mail earns when the
     * create_lead_for_unknown_senders flag is on. Every prerequisite (owner,
     * pipeline stage, email source, lead type) is resolved before the person
     * is created, so a missing seed leaves the mail stored unlinked instead of
     * an orphan person that would block a later retry. Repeat mail never
     * reaches here: the sender lookup above finds the created person.
     *
     * @return array{0: int|null, 1: int|null}
     */
    protected function createPersonAndLeadForUnknownSender(InboundMessage $message, string $senderEmail): array
    {
        $senderEmail = trim($senderEmail);

        if (! filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
            return [null, null];
        }

        $personId = null;

        try {
            $owner = $this->resolveUnknownSenderLeadOwner();
            $pipeline = $this->pipelineRepository->getDefaultPipeline();
            $stage = $pipeline?->stages()->orderBy('sort_order')->first() ?? $pipeline?->stages()->first();
            $source = $this->resolveSeededEmailSource();
            $type = $this->typeRepository->first();

            if (! $owner || ! $pipeline || ! $stage || ! $source || ! $type) {
                Log::warning('[inbound-email] Not creating a lead for an unknown sender: a prerequisite is missing.', [
                    'from' => $senderEmail,
                    'owner' => (bool) $owner,
                    'pipeline' => (bool) $pipeline,
                    'stage' => (bool) $stage,
                    'source' => (bool) $source,
                    'type' => (bool) $type,
                ]);

                return [null, null];
            }

            $personName = trim((string) $message->name) ?: strstr($senderEmail, '@', true) ?: $senderEmail;

            Event::dispatch('contacts.person.create.before');

            $person = $this->personRepository->create([
                'entity_type' => 'persons',
                'name' => $personName,
                'emails' => [['value' => $senderEmail, 'label' => 'work']],
                'contact_numbers' => [],
                'user_id' => $owner->id,
            ]);

            $personId = $person->id;

            Event::dispatch('contacts.person.create.after', $person);

            $title = trim((string) preg_replace('/^(re|fwd|fw)\s*:\s*/i', '', trim((string) $message->subject)));

            $title = mb_substr($title !== '' ? $title : 'New lead from email', 0, 255);

            Event::dispatch('lead.create.before');

            $lead = $this->leadRepository->create([
                'entity_type' => 'leads',
                'title' => $title,
                'lead_value' => 0,
                'user_id' => $owner->id,
                'lead_source_id' => $source->id,
                'lead_type_id' => $type->id,
                'lead_pipeline_id' => $pipeline->id,
                'lead_pipeline_stage_id' => $stage->id,
                'person' => ['id' => $person->id],
            ]);

            Event::dispatch('lead.create.after', $lead);

            return [$personId, $lead->id];
        } catch (\Throwable $exception) {
            Log::warning('[inbound-email] Could not create a lead for an unknown sender; storing the mail unlinked.', [
                'from' => $senderEmail,
                'error' => $exception->getMessage(),
            ]);

            return [$personId, null];
        }
    }

    /**
     * The configured owner when one is set and exists, else the first
     * administrator, else the first user. Mirrors the seeded-admin lookup the
     * test helper uses, without inventing a user when none exists.
     */
    protected function resolveUnknownSenderLeadOwner(): mixed
    {
        $configuredId = config('mail-receiver.unknown_sender_lead_user_id');

        if ($configuredId) {
            $configured = $this->userRepository->find($configuredId);

            if ($configured) {
                return $configured;
            }
        }

        $admin = $this->userRepository->scopeQuery(fn ($query) => $query
            ->whereHas('role', fn ($query) => $query->where('permission_type', 'all'))
            ->orderBy('id'))
            ->first();

        return $admin ?? $this->userRepository->first();
    }

    /**
     * The seeded email lead source, matched by its seeded name in any install
     * locale — the same name lookup LeadCaptureService uses for the web-form
     * source. The seeder inserts it as source 1, but the name is the stable
     * key when locales rename the row.
     */
    protected function resolveSeededEmailSource(): mixed
    {
        $locales = array_filter(array_merge(
            [app()->getLocale()],
            array_keys(config('app.available_locales') ?? []),
            ['en']
        ));

        $names = ['Email'];

        foreach (array_unique($locales) as $locale) {
            $names[] = trans('installer::app.seeders.lead.source.email', [], $locale);
        }

        foreach (array_values(array_unique(array_filter($names))) as $name) {
            if ($source = $this->sourceRepository->findOneByField('name', $name)) {
                return $source;
            }
        }

        return null;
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
