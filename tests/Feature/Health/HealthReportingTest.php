<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Sentry\ClientBuilder;
use Sentry\Event;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\HubInterface;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;

uses(DatabaseTransactions::class);

beforeEach(function () {
    // Recording transport: the boundary where the SDK hands an event to the network.
    $transport = new class implements TransportInterface
    {
        public array $events = [];

        public function send(Event $event): Result
        {
            $this->events[] = $event;

            return new Result(ResultStatus::success(), $event);
        }

        public function close(?int $_timeout = null): Result
        {
            return new Result(ResultStatus::success());
        }
    };

    $hub = new Hub(ClientBuilder::create([
        'dsn' => 'https://public@example.test/1',
        'default_integrations' => false,
        'traces_sample_rate' => 0.0,
        'transport' => $transport,
    ])->getClient());

    SentrySdk::setCurrentHub($hub);

    app()->instance(HubInterface::class, $hub);
    app()->instance('health-reporting.transport', $transport);
});

it('sends nothing to Sentry when the health probe fails on a dead database', function () {
    config([
        'database.connections.health-check-dead' => [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 1,
            'database' => 'sijilna_health_check_probe',
            'username' => 'health_check_probe',
            'password' => 'health_check_probe',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => null,
        ],
        'database.default' => 'health-check-dead',
        'app.debug' => false,
    ]);

    $response = test()->get('/up');

    expect($response->getStatusCode())->toBe(500)
        ->and(app('health-reporting.transport')->events)->toBe([]);
});

it('sends nothing to Sentry when the health probe fails on an unreachable queue backend', function () {
    config([
        'queue.default' => 'health-check-broken-queue',
        'queue.connections.health-check-broken-queue' => [
            'driver' => 'database',
            'connection' => 'mysql',
            'table' => 'health_check_jobs_that_do_not_exist',
            'queue' => 'default',
            'retry_after' => 90,
        ],
        'app.debug' => false,
    ]);

    $response = test()->get('/up');

    expect($response->getStatusCode())->toBe(500)
        ->and(app('health-reporting.transport')->events)->toBe([]);
});

it('sends exactly one event for an ordinary exception in the same setup', function () {
    Route::get('/health-sentry-reporting-proof', function () {
        throw new RuntimeException('An ordinary failure worth fixing.');
    });

    $response = test()->get('/health-sentry-reporting-proof');

    expect($response->getStatusCode())->toBe(500)
        ->and(app('health-reporting.transport')->events)->toHaveCount(1)
        ->and(app('health-reporting.transport')->events[0]->getExceptions()[0]->getValue())->toBe('An ordinary failure worth fixing.');
});
