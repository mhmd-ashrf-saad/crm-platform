<?php

namespace App\Support\Mail;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

// Report before re-throwing so a caller that swallows the exception still logs the failure.
class ReportingTransport implements TransportInterface
{
    public function __construct(protected TransportInterface $transport) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        try {
            return $this->transport->send($message, $envelope);
        } catch (\Throwable $e) {
            report($e);

            throw $e;
        }
    }

    /**
     * Keeps the transport's own description (`smtp://smtp-relay.brevo.com:587`), so an error
     * that prints the mailer still names the server it tried.
     */
    public function __toString(): string
    {
        return (string) $this->transport;
    }
}
