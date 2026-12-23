<?php

use App\Providers\MailDeliveryServiceProvider;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Webkul\Admin\Notifications\Common;

// ReportingTransport reports a failed send before re-throwing, so a swallowed
// exception still leaves a log line from the workflow mail action.
uses(DatabaseTransactions::class);
beforeEach(function () {
    /**
     * Loopback port 2: nothing ever listens there, so the connection is refused immediately.
     * No network, no DNS, no waiting on a timeout.
     */
    config([
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => '127.0.0.1',
        'mail.mailers.smtp.port' => 2,
        'mail.mailers.smtp.username' => null,
        'mail.mailers.smtp.password' => null,
        'mail.mailers.smtp.encryption' => null,
        'mail.mailers.smtp.timeout' => 2,
    ]);

    Mail::purge();
});

it('raises the transport failure instead of turning it into a success', function () {
    /**
     * Asserted by hand rather than with `toThrow(TransportExceptionInterface::class)`:
     * Pest treats a string that is not a *class* as a message substring, and this is an
     * interface.
     */
    $thrown = null;

    try {
        Mail::raw('probe', fn ($message) => $message
            ->to('probe@example.invalid')
            ->subject('probe'));
    } catch (Throwable $e) {
        $thrown = $e;
    }

    expect($thrown)->toBeInstanceOf(TransportExceptionInterface::class);
});

it('reports the failure even when the caller swallows it, the way the workflow email action does', function () {
    $reported = [];

    $handler = Mockery::mock(ExceptionHandler::class);
    $handler->shouldIgnoreMissing();
    $handler->shouldReceive('report')->andReturnUsing(function (Throwable $e) use (&$reported) {
        $reported[] = $e;
    });

    app()->instance(ExceptionHandler::class, $handler);

    config(['queue.default' => 'database']);

    $jobsBefore = DB::table('jobs')->count();
    $failedBefore = DB::table('failed_jobs')->count();

    // The exact shape of the workflow mail action: send inside an empty catch block.
    try {
        Mail::send(new Common([
            'to' => ['probe@example.invalid'],
            'subject' => 'Workflow email',
            'body' => 'Probe',
        ]));
    } catch (Exception $e) {
    }

    expect($reported)->toHaveCount(1);
    expect($reported[0])->toBeInstanceOf(TransportExceptionInterface::class);
    expect(DB::table('jobs')->count())->toBe($jobsBefore);
    expect(DB::table('failed_jobs')->count())->toBe($failedBefore);
});

it('logs a critical warning when production is configured with a mailer that never delivers', function () {
    config(['mail.default' => 'log']);
    app()['env'] = 'production';

    Log::spy();

    (new MailDeliveryServiceProvider(app()))->guardAgainstSilentMailer();

    Log::shouldHaveReceived('critical')
        ->withArgs(fn (string $message) => str_contains($message, 'MAIL_MAILER=log'))
        ->once();
});
