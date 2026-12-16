<?php

namespace Webkul\Email\InboundEmailProcessor;

use Webklex\IMAP\Facades\Client;
use Webkul\Email\Enums\SupportedFolderEnum;
use Webkul\Email\InboundEmailProcessor\Contracts\InboundEmailProcessor;
use Webkul\Email\InboundEmailProcessor\Contracts\PollsMailbox;

class WebklexImapEmailProcessor implements InboundEmailProcessor, PollsMailbox
{
    protected $client;

    public function __construct(
        protected InboundMessageStore $inboundMessageStore,
    ) {
        $this->client = Client::make($this->getDefaultConfigs());

        $this->client->connect();

        if (! $this->client->isConnected()) {
            throw new \Exception('Failed to connect to the mail server.');
        }
    }

    public function __destruct()
    {
        $this->client->disconnect();
    }

    public function processMessagesFromAllFolders()
    {
        try {
            $rootFolders = $this->client->getFolders();

            $this->processMessagesFromLeafFolders($rootFolders);
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    public function processMessage($message = null): void
    {
        $this->inboundMessageStore->store($this->toInboundMessage($message));
    }

    protected function toInboundMessage($message): InboundMessage
    {
        $attributes = $message->getAttributes();

        $messageId = isset($attributes['message_id']) ? $attributes['message_id']->first() : null;

        $fromAttribute = isset($attributes['from']) ? $attributes['from']->first() : null;

        $references = $messageId ? [$messageId] : [];

        if (isset($attributes['references'])) {
            array_push($references, ...$attributes['references']->all());
        }

        $folderName = match ($message->getFolder()->name) {
            'INBOX' => SupportedFolderEnum::INBOX->value,
            'Important' => SupportedFolderEnum::IMPORTANT->value,
            'Starred' => SupportedFolderEnum::STARRED->value,
            'Drafts' => SupportedFolderEnum::DRAFT->value,
            'Sent Mail' => SupportedFolderEnum::SENT->value,
            'Trash' => SupportedFolderEnum::TRASH->value,
            default => '',
        };

        return new InboundMessage(
            messageId: $messageId,
            from: $fromAttribute->mail ?? null,
            name: $fromAttribute->personal ?? null,
            to: $this->getEmailsByAttributeCode($attributes, 'to'),
            subject: isset($attributes['subject']) ? $attributes['subject']->first() : null,
            body: (string) ($message->bodies['html'] ?? $message->bodies['text'] ?? ''),
            inReplyTo: isset($attributes['in_reply_to']) ? $attributes['in_reply_to']->first() : null,
            references: $references,
            folder: $folderName,
            cc: $this->getEmailsByAttributeCode($attributes, 'cc'),
            bcc: $this->getEmailsByAttributeCode($attributes, 'bcc'),
            isRead: (bool) $message->flags()->has('seen'),
            receivedAt: isset($message->date) && $message->date ? $this->convertToDesiredTimezone($message->date->toDate()) : null,
            attachments: $message->hasAttachments() ? collect($message->getAttachments())->all() : [],
            uniqueId: $messageId,
        );
    }

    protected function processMessagesFromLeafFolders($rootFoldersCollection = null): void
    {
        $rootFoldersCollection->each(function ($folder) {
            if (! $folder->children->isEmpty()) {
                $this->processMessagesFromLeafFolders($folder->children);

                return;
            }

            if (in_array($folder->name, ['All Mail'])) {
                return;
            }

            return $folder->query()->since(now()->subDays(10))->get()->each(function ($message) {
                $this->processMessage($message);
            });
        });
    }

    protected function getEmailsByAttributeCode(array $attributes, string $attributeCode): array
    {
        $emails = [];

        if (isset($attributes[$attributeCode])) {
            $emails = collect($attributes[$attributeCode]->all())->map(fn ($attribute) => $attribute->mail)->toArray();
        }

        return $emails;
    }

    protected function convertToDesiredTimezone($carbonDate, $targetTimezone = null)
    {
        $targetTimezone = $targetTimezone ?: config('app.timezone');

        return $carbonDate->clone()->setTimezone($targetTimezone);
    }

    protected function getDefaultConfigs(): array
    {
        $defaultConfig = config('imap.accounts.default');

        $defaultConfig['host'] = core()->getConfigData('email.imap.account.host') ?: $defaultConfig['host'];

        $defaultConfig['port'] = core()->getConfigData('email.imap.account.port') ?: $defaultConfig['port'];

        $defaultConfig['encryption'] = core()->getConfigData('email.imap.account.encryption') ?: $defaultConfig['encryption'];

        $defaultConfig['validate_cert'] = (bool) core()->getConfigData('email.imap.account.validate_cert');

        $defaultConfig['username'] = core()->getConfigData('email.imap.account.username') ?: $defaultConfig['username'];

        $defaultConfig['password'] = core()->getConfigData('email.imap.account.password') ?: $defaultConfig['password'];

        return $defaultConfig;
    }
}
