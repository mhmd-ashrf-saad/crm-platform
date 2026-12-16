<?php

namespace Webkul\Email\InboundEmailProcessor;

use Illuminate\Support\Facades\Log;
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
        // Connecting here made merely resolving this processor (for example the
        // driver binding) fail on an unreachable mailbox, so the connection is
        // made lazily by client() the first time a poll actually needs it.
    }

    public function __destruct()
    {
        try {
            if ($this->client && (! method_exists($this->client, 'isConnected') || $this->client->isConnected())) {
                $this->client->disconnect();
            }
        } catch (\Throwable) {
            // A destructor must never throw while the engine is shutting down.
        }
    }

    public function processMessagesFromAllFolders()
    {
        try {
            $rootFolders = $this->client()->getFolders();

            $this->processMessagesFromLeafFolders($rootFolders);
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    public function processMessage($message = null): void
    {
        $this->inboundMessageStore->store($this->toInboundMessage($message));
    }

    protected function client()
    {
        if ($this->client === null) {
            $this->client = Client::make($this->getDefaultConfigs());

            $this->client->connect();

            if (! $this->client->isConnected()) {
                throw new \Exception('Failed to connect to the mail server.');
            }
        }

        return $this->client;
    }

    protected function toInboundMessage($message): InboundMessage
    {
        $attributes = $message->getAttributes();

        $messageId = isset($attributes['message_id']) ? $attributes['message_id']->first() : null;

        $fromAttribute = isset($attributes['from']) ? $attributes['from']->first() : null;

        $references = $messageId ? [$messageId] : [];

        if (isset($attributes['references'])) {
            $references = array_merge($references, $this->flattenReferenceIds($attributes['references']->all()));
        }

        $folder = $message->getFolder();

        $folderName = match (is_object($folder) ? ($folder->name ?? null) : null) {
            'INBOX' => SupportedFolderEnum::INBOX->value,
            'Important' => SupportedFolderEnum::IMPORTANT->value,
            'Starred' => SupportedFolderEnum::STARRED->value,
            'Drafts' => SupportedFolderEnum::DRAFT->value,
            'Sent Mail' => SupportedFolderEnum::SENT->value,
            'Trash' => SupportedFolderEnum::TRASH->value,
            // An unrecognised mailbox folder is filed as inbox rather than in
            // an empty folder no mailbox view lists.
            default => SupportedFolderEnum::INBOX->value,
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

    /**
     * The References header can arrive nested (a list of lists) depending on
     * the mailbox, and reference_ids is a flat string column: flatten any
     * nesting and keep only non-empty strings.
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

    protected function processMessagesFromLeafFolders($rootFoldersCollection = null): void
    {
        $allowedFolders = $this->allowedFolders();

        $windowDays = $this->windowDays();

        $rootFoldersCollection->each(function ($folder) use ($allowedFolders, $windowDays) {
            try {
                if (! $folder->children->isEmpty()) {
                    $this->processMessagesFromLeafFolders($folder->children);

                    return;
                }

                if (! in_array($folder->name, $allowedFolders, true)) {
                    return;
                }

                $folder->query()->since(now()->subDays($windowDays))->get()->each(function ($message) use ($folder) {
                    // One malformed message must not abort the whole poll: the
                    // remaining messages are still filed on this run.
                    try {
                        $this->processMessage($message);
                    } catch (\Throwable $e) {
                        Log::warning('[inbound-email] Skipping a message that failed to process.', [
                            'folder' => $folder->name,
                            'error' => $e->getMessage(),
                        ]);
                    }
                });
            } catch (\Throwable $e) {
                Log::warning('[inbound-email] Skipping a folder that failed to process.', [
                    'folder' => $folder->name ?? null,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    /**
     * @return array<int, string>
     */
    protected function allowedFolders(): array
    {
        $folders = config('mail-receiver.imap_folders', ['INBOX']);

        if (is_string($folders)) {
            $folders = array_filter(array_map('trim', explode(',', $folders)));
        }

        $folders = array_values(array_filter(is_array($folders) ? $folders : [], fn ($folder) => is_string($folder) && $folder !== ''));

        return $folders === [] ? ['INBOX'] : $folders;
    }

    protected function windowDays(): int
    {
        return max(0, (int) config('mail-receiver.imap_window_days', 10));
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

        $defaultConfig['validate_cert'] = $this->parseValidateCert(
            core()->getConfigData('email.imap.account.validate_cert'),
            $defaultConfig['validate_cert'] ?? true
        );

        $defaultConfig['username'] = core()->getConfigData('email.imap.account.username') ?: $defaultConfig['username'];

        // The IMAP password comes from the IMAP_PASSWORD environment variable
        // (config/imap.php) only, never from a database-stored setting, so no
        // plaintext credential sits in core_config.
        $defaultConfig['password'] = (string) config('imap.accounts.default.password', '');

        return $defaultConfig;
    }

    /**
     * A stored empty string or missing value means "not set" and must fall
     * back to the configured default; only an explicit off value disables
     * certificate validation.
     */
    protected function parseValidateCert(mixed $stored, mixed $fallback): bool
    {
        if (is_bool($stored)) {
            return $stored;
        }

        if ($stored === null || (is_string($stored) && trim($stored) === '')) {
            return $this->parseBool($fallback, true);
        }

        if (is_int($stored) || is_float($stored)) {
            return $stored != 0;
        }

        if (is_string($stored)) {
            $normalized = strtolower(trim($stored));

            if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
                return false;
            }
        }

        return $this->parseBool($fallback, true);
    }

    protected function parseBool(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return $value != 0;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
                return false;
            }
        }

        return $default;
    }
}
