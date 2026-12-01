<?php

use Webkul\Core\Core;

it('reports the application healthy while the database and the queue answer', function () {
    test()->get('/up')->assertOk();
});

it('reports the application healthy while the queue uses the database driver and its table answers', function () {
    config([
        'queue.default' => 'health-check-database',
        'queue.connections.health-check-database' => [
            'driver' => 'database',
            'connection' => 'mysql',
            'table' => 'jobs',
            'queue' => 'default',
            'retry_after' => 90,
        ],
    ]);

    test()->get('/up')->assertOk();
});

it('reports the application unhealthy when the database cannot answer a query', function () {
    config([
        'database.connections.health-check-dead' => [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 1,
            'database' => 'krayin_health_check_probe',
            'username' => 'health_check_probe',
            'password' => 'health_check_probe',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => null,
        ],
        'database.default' => 'health-check-dead',

        // Deployed configuration: debug on rethrows and renders a stack trace.
        'app.debug' => false,
    ]);

    $response = test()->get('/up');

    expect($response->getStatusCode())->toBe(500)
        ->and($response->getContent())
        ->not->toContain('health-check-dead')
        ->not->toContain('krayin_health_check_probe')
        ->not->toContain('health_check_probe')
        ->not->toContain('Stack trace')
        ->not->toContain('vendor/laravel');
});

it('reports the application unhealthy when the queue backend cannot be reached', function () {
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
        ->and($response->getContent())
        ->not->toContain('health_check_jobs_that_do_not_exist')
        ->not->toContain('SQLSTATE');
});

it('reports the running version to a probe arriving on the loopback socket', function () {
    $response = test()->get('/up');

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toContain('application/json')
        ->and($response->json('status'))->toBe('up')
        ->and($response->json('version'))->toBe(Core::KRAYIN_VERSION);
});

it('withholds the version when a forwarded header arrives on the loopback socket', function (string $header) {
    $response = test()->get('/up', [$header => '203.0.113.9']);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->json('status'))->toBe('up')
        ->and($response->json())->not->toHaveKey('version');
})->with(['X-Forwarded-For', 'CF-Connecting-IP', 'X-Real-IP', 'Forwarded']);

it('withholds the version even when the forwarded address is itself loopback', function () {
    $response = test()->get('/up', ['CF-Connecting-IP' => '127.0.0.1']);

    expect($response->json())->not->toHaveKey('version');
});

it('withholds the version from a private peer that carries no forwarded header', function () {
    $response = test()->get('/up', ['REMOTE_ADDR' => '172.18.0.5']);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->json('status'))->toBe('up')
        ->and($response->json())->not->toHaveKey('version');
});

it('reports the application unhealthy in JSON without disclosing the version', function () {
    config([
        'database.connections.health-check-dead' => [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 1,
            'database' => 'krayin_health_check_probe',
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

    $response = test()->get('/up', ['X-Forwarded-For' => '203.0.113.9']);

    expect($response->getStatusCode())->toBe(500)
        ->and($response->json('status'))->toBe('down')
        ->and($response->json())->not->toHaveKey('version');
});
