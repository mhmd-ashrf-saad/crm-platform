<?php

namespace Webkul\Email\InboundEmailProcessor;

class InboundMessage
{
    public function __construct(
        public ?string $messageId,
        public string|array|null $from,
        public ?string $name = null,
        public array $to = [],
        public ?string $subject = null,
        public string $body = '',
        public ?string $inReplyTo = null,
        public array $references = [],
        public string $folder = 'inbox',
        public array $cc = [],
        public array $bcc = [],
        public string|array|null $sender = null,
        public bool $isRead = false,
        public mixed $receivedAt = null,
        public array $attachments = [],
        public ?string $uniqueId = null,
    ) {}

    public function senderEmail(): ?string
    {
        foreach ([$this->from, $this->sender] as $candidate) {
            $email = self::firstEmailAddress($candidate);

            if ($email) {
                return $email;
            }
        }

        return null;
    }

    public static function firstEmailAddress(string|array|null $value): ?string
    {
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        if (preg_match('/<([^>]+)>/', $value, $matches)) {
            $value = $matches[1];
        }

        return trim($value);
    }
}
