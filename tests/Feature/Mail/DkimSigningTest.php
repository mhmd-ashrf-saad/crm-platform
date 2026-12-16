<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

function dkimTestKeyPair(): array
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privatePem);

    return [$privatePem, openssl_pkey_get_details($key)['key']];
}

function dkimCapturedRaw(): string
{
    $transport = Mail::mailer()->getSymfonyTransport();

    while (str_starts_with($transport::class, 'App\\Support\\Mail\\')) {
        $property = new ReflectionProperty($transport, 'transport');
        $property->setAccessible(true);
        $transport = $property->getValue($transport);
    }

    $sent = collect($transport->messages())->first();

    if (! $sent) {
        return '';
    }

    $signature = $sent->getOriginalMessage()->getHeaders()->get('DKIM-Signature');

    return $signature ? 'DKIM-Signature: '.$signature->getBody() : '';
}

beforeEach(function () {
    config([
        'mail.default' => 'array',
        'mail.from.address' => 'probe@acme.test',
        'mail.from.name' => 'Probe',
        'mail.domain' => 'acme.test',
        'mail.dkim' => ['selector' => null, 'domain' => null, 'key' => null],
    ]);

    Mail::purge('array');
});

it('adds no DKIM-Signature header when DKIM is not configured', function () {
    Mail::raw('hi', fn ($message) => $message->to('dest@dest.test')->subject('probe'));

    expect(dkimCapturedRaw())->not->toContain('DKIM-Signature:');
});

it('signs with DKIM when MAIL_DKIM_* is complete', function () {
    [$privatePem] = dkimTestKeyPair();

    config(['mail.dkim' => ['selector' => 'test1', 'domain' => 'acme.test', 'key' => $privatePem]]);

    Mail::purge('array');
    Mail::raw('hi', fn ($message) => $message->to('dest@dest.test')->subject('probe'));

    $raw = dkimCapturedRaw();

    expect($raw)->toContain('DKIM-Signature:')
        ->and($raw)->toContain('d=acme.test')
        ->and($raw)->toContain('s=test1');
});

it('signs when the DKIM key carries escaped newlines as it arrives from env', function () {
    [$privatePem] = dkimTestKeyPair();

    config(['mail.dkim' => ['selector' => 'test1', 'domain' => 'acme.test', 'key' => str_replace("\n", '\\n', $privatePem)]]);

    Mail::purge('array');
    Mail::raw('hi', fn ($message) => $message->to('dest@dest.test')->subject('probe'));

    expect(dkimCapturedRaw())->toContain('DKIM-Signature:')
        ->and(dkimCapturedRaw())->toContain('d=acme.test');
});

it('does not sign and logs critical naming the missing keys when DKIM env is partial', function () {
    config(['mail.dkim' => ['selector' => 'test1', 'domain' => null, 'key' => null]]);

    Log::spy();

    Mail::purge('array');
    Mail::raw('hi', fn ($message) => $message->to('dest@dest.test')->subject('probe'));

    Log::shouldHaveReceived('critical')
        ->withArgs(fn (string $message) => str_contains($message, 'MAIL_DKIM_DOMAIN') && str_contains($message, 'MAIL_DKIM_KEY'))
        ->atLeast()->once();

    expect(dkimCapturedRaw())->not->toContain('DKIM-Signature:');
});
