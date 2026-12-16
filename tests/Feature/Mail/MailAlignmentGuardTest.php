<?php

use App\Providers\MailDeliveryServiceProvider;
use Illuminate\Support\Facades\Log;

function alignmentGuardRun(): void
{
    (new MailDeliveryServiceProvider(app()))->guardAgainstMailAlignment();
}

function alignmentConfigFresh(array $envs): array
{
    foreach (['MAIL_DOMAIN', 'MAIL_FROM_ADDRESS', 'MAIL_VERIFY_PEER'] as $key) {
        unset($_ENV[$key], $_SERVER[$key]);
        putenv($key);
    }

    foreach ($envs as $key => $value) {
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv("{$key}={$value}");
    }

    return require config_path('mail.php');
}

beforeEach(function () {
    $this->envBackup = [];

    foreach (['MAIL_DOMAIN', 'MAIL_FROM_ADDRESS', 'MAIL_VERIFY_PEER'] as $key) {
        $this->envBackup[$key] = [getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null];
    }
});

afterEach(function () {
    foreach ($this->envBackup as $key => [$put, $env, $server]) {
        if ($put === false) {
            putenv($key);
        } else {
            putenv("{$key}={$put}");
        }
        if ($env === null) {
            unset($_ENV[$key]);
        } else {
            $_ENV[$key] = $env;
        }
        if ($server === null) {
            unset($_SERVER[$key]);
        } else {
            $_SERVER[$key] = $server;
        }
    }
});

it('logs critical when the from domain differs from MAIL_DOMAIN', function () {
    config(['mail.from.address' => 'support@acme.test', 'mail.domain' => 'other.test']);

    Log::spy();
    alignmentGuardRun();

    Log::shouldHaveReceived('critical')
        ->withArgs(fn (string $message) => str_contains($message, 'MAIL_FROM_ADDRESS') && str_contains($message, 'MAIL_DOMAIN'))
        ->once();
});

it('stays silent when from and MAIL_DOMAIN align', function () {
    config(['mail.from.address' => 'support@acme.test', 'mail.domain' => 'acme.test']);

    Log::spy();
    alignmentGuardRun();

    Log::shouldNotHaveReceived('critical');
});

it('logs critical when the message-id domain is still the webkul.com default', function () {
    config(['mail.from.address' => 'support@acme.test', 'mail.domain' => 'webkul.com']);

    Log::spy();
    alignmentGuardRun();

    Log::shouldHaveReceived('critical')
        ->withArgs(fn (string $message) => str_contains($message, 'webkul.com'))
        ->once();
});

it('logs critical for an empty or invalid from address', function () {
    config(['mail.from.address' => '', 'mail.domain' => 'acme.test']);

    Log::spy();
    alignmentGuardRun();

    Log::shouldHaveReceived('critical')
        ->withArgs(fn (string $message) => str_contains($message, 'MAIL_FROM_ADDRESS'))
        ->once();
});

it('logs critical for a reserved example domain', function () {
    config(['mail.from.address' => 'support@example.com', 'mail.domain' => 'example.com']);

    Log::spy();
    alignmentGuardRun();

    Log::shouldHaveReceived('critical')
        ->once();
});

it('never puts a configured secret value in the alignment warning', function () {
    config([
        'mail.from.address' => 'support@acme.test',
        'mail.domain' => 'other.test',
        'mail.mailers.smtp.password' => 's3cr3t-smtp-value-xyz',
    ]);

    Log::spy();
    alignmentGuardRun();

    Log::shouldHaveReceived('critical')
        ->withArgs(fn (string $message) => ! str_contains($message, 's3cr3t-smtp-value-xyz'))
        ->once();
});

it('derives the message-id domain from MAIL_FROM_ADDRESS when MAIL_DOMAIN is unset', function () {
    $config = alignmentConfigFresh(['MAIL_FROM_ADDRESS' => 'support@derived.test']);

    expect($config['domain'])->toBe('derived.test');
});

it('lets an explicit MAIL_DOMAIN win over the derived domain', function () {
    $config = alignmentConfigFresh(['MAIL_FROM_ADDRESS' => 'support@derived.test', 'MAIL_DOMAIN' => 'explicit.test']);

    expect($config['domain'])->toBe('explicit.test');
});

it('keeps the legacy fallback when neither MAIL_DOMAIN nor a usable from address exists', function () {
    $config = alignmentConfigFresh([]);

    expect($config['domain'])->toBe('webkul.com');
});

it('keeps verify_peer off by default and honours MAIL_VERIFY_PEER', function () {
    expect(alignmentConfigFresh([])['mailers']['smtp']['verify_peer'])->toBeFalse();

    expect(alignmentConfigFresh(['MAIL_VERIFY_PEER' => 'true'])['mailers']['smtp']['verify_peer'])->toBeTrue();
});
