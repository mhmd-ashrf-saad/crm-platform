<?php

namespace App\Support\Mail;

use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Crypto\DkimSigner;

/**
 * Builds every mailer with a transport that reports its own failures.
 *
 * `build()` is the single place Laravel constructs a `Mailer` — the default mailer, every
 * named mailer, and every rebuild after `Mail::purge()` — so wrapping there covers all of
 * them, and no mail configuration has to change to get the behaviour.
 *
 * `Mail::fake()` swaps this manager out entirely, so tests that assert on mail are unaffected.
 */
class ReportingMailManager extends MailManager
{
    public function build($config)
    {
        $mailer = parent::build($config);

        $transport = $mailer->getSymfonyTransport();

        if ($signer = $this->dkimSigner()) {
            $transport = new DkimSigningTransport($transport, $signer);
        }

        $mailer->setSymfonyTransport(new ReportingTransport($transport));

        return $mailer;
    }

    // Providers that sign via CNAME delegation (Brevo) must leave MAIL_DKIM_* unset: double-signing corrupts.
    protected function dkimSigner(): ?DkimSigner
    {
        $dkim = config('mail.dkim') ?? [];
        $values = [
            'MAIL_DKIM_SELECTOR' => trim((string) ($dkim['selector'] ?? '')),
            'MAIL_DKIM_DOMAIN' => trim((string) ($dkim['domain'] ?? '')),
            'MAIL_DKIM_KEY' => trim((string) ($dkim['key'] ?? '')),
        ];

        $missing = array_keys(array_filter($values, fn ($value) => $value === ''));

        if (count($missing) === 3) {
            return null;
        }

        if ($missing !== []) {
            Log::critical(
                'mail: DKIM signing is partially configured; missing '.implode(', ', $missing).
                '. No message will be signed until MAIL_DKIM_SELECTOR, MAIL_DKIM_DOMAIN and MAIL_DKIM_KEY are all set, or all three are unset when the provider signs mail itself.'
            );

            return null;
        }

        $key = $values['MAIL_DKIM_KEY'];

        if (! str_starts_with($key, 'file://')) {
            $key = str_replace('\\n', "\n", $key);
        }

        try {
            return new DkimSigner($key, $values['MAIL_DKIM_DOMAIN'], $values['MAIL_DKIM_SELECTOR']);
        } catch (\Throwable $e) {
            Log::critical('mail: MAIL_DKIM_KEY could not be loaded ('.$e->getMessage().'); DKIM signing is disabled for this instance.');

            return null;
        }
    }
}
