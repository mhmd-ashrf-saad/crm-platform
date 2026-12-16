<?php

namespace Webkul\Email\InboundEmailProcessor;

use Illuminate\Http\UploadedFile;
use Webkul\Email\Helpers\Parser;
use Webkul\Email\InboundEmailProcessor\Contracts\InboundEmailProcessor;

class SendgridEmailProcessor implements InboundEmailProcessor
{
    public function __construct(
        protected Parser $emailParser,
        protected InboundMessageStore $inboundMessageStore,
    ) {}

    public function processMessagesFromAllFolders()
    {
        // Inbound Parse POSTs one message to a webhook; there is no mailbox here to poll.
        throw new \Exception('Currently bulk processing is not supported for Sendgrid.');
    }

    public function processMessage($message = null): void
    {
        $inboundMessage = $this->toInboundMessage($message);

        $this->inboundMessageStore->store($inboundMessage);

        foreach ($inboundMessage->attachments as $attachment) {
            if ($attachment instanceof UploadedFile && $attachment->isValid() && is_file($attachment->getRealPath())) {
                @unlink($attachment->getRealPath());
            }
        }
    }

    protected function toInboundMessage($message = null): InboundMessage
    {
        $this->emailParser->setText($message);

        $messageId = $this->emailParser->getHeader('message-id') ?: null;

        $referenceIds = array_filter(array_map('trim', explode(' ', (string) (htmlspecialchars_decode((string) $this->emailParser->getHeader('references')) ?: ''))));

        $reply = $this->emailParser->getMessageBody('text') ?: $this->emailParser->getTextMessageBody();

        return new InboundMessage(
            messageId: $messageId ? (string) $messageId : null,
            from: $this->emailParser->parseEmailAddress('from'),
            name: $this->emailParser->parseSenderName(),
            to: $this->emailParser->parseEmailAddress('to'),
            subject: $this->emailParser->getHeader('subject') ?: null,
            body: (string) ($reply ?: ''),
            inReplyTo: ($this->emailParser->getHeader('in-reply-to') ? (string) htmlspecialchars_decode((string) $this->emailParser->getHeader('in-reply-to')) : null),
            references: array_values($referenceIds),
            folder: 'inbox',
            cc: $this->emailParser->parseEmailAddress('cc'),
            bcc: $this->emailParser->parseEmailAddress('bcc'),
            sender: $this->emailParser->parseEmailAddress('sender'),
            attachments: $this->convertedAttachments(),
            uniqueId: time().'@'.config('mail.domain'),
        );
    }

    protected function convertedAttachments(): array
    {
        $attachments = [];

        foreach ($this->emailParser->getAttachments() as $attachment) {
            $path = tempnam(sys_get_temp_dir(), 'inbound-att-');

            if ($path === false) {
                continue;
            }

            file_put_contents($path, $attachment->getContent());

            $attachments[] = new UploadedFile(
                $path,
                $attachment->filename,
                $attachment->contentType,
                null,
                true
            );
        }

        return $attachments;
    }
}
