<?php

namespace App\Support\Mail;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Crypto\DkimSigner;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\RawMessage;

class DkimSigningTransport implements TransportInterface
{
    public function __construct(
        protected TransportInterface $transport,
        protected DkimSigner $signer
    ) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        if ($message instanceof Message) {
            $message = $this->signer->sign($message);
        }

        return $this->transport->send($message, $envelope);
    }

    public function __toString(): string
    {
        return (string) $this->transport;
    }
}
