<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Core\Core;

uses(DatabaseTransactions::class);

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

        // Deployed configuration: debug on rethrows and renders a stack trace.
        'app.debug' => false,
    ]);

    $response = test()->get('/up');

    expect($response->getStatusCode())->toBe(500)
        ->and($response->getContent())
        ->not->toContain('health-check-dead')
        ->not->toContain('sijilna_health_check_probe')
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
        ->and($response->json('version'))->toBe(Core::SIJILNA_VERSION);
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

it('reports the running version to a loopback peer read from the socket', function (string $peer) {
    $response = test()->get('/up', ['REMOTE_ADDR' => $peer]);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->json('status'))->toBe('up')
        ->and($response->json('version'))->toBe(Core::SIJILNA_VERSION);
})->with([
    'ipv4 loopback' => '127.0.0.1',
    'ipv6 loopback' => '::1',
]);

it('reports the running version to a private peer that carries no forwarded header', function (string $peer) {
    $response = test()->get('/up', ['REMOTE_ADDR' => $peer]);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->json('status'))->toBe('up')
        ->and($response->json('version'))->toBe(Core::SIJILNA_VERSION);
})->with([
    'docker bridge 172.19.0.4' => '172.19.0.4',
    'docker bridge 172.18.0.5' => '172.18.0.5',
    'rfc1918 10.0.0.0/8' => '10.0.0.5',
    'rfc1918 192.168.0.0/16' => '192.168.1.5',
    'ipv6 unique local fd00::/8' => 'fd00::1',
    'ipv4-mapped private peer' => '::ffff:172.19.0.4',
]);

it('withholds the version when a forwarded header arrives from a private peer', function (string $header) {
    $response = test()->get('/up', ['REMOTE_ADDR' => '172.19.0.4', $header => '203.0.113.9']);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->json('status'))->toBe('up')
        ->and($response->json())->not->toHaveKey('version');
})->with(['X-Forwarded-For', 'CF-Connecting-IP', 'X-Real-IP', 'Forwarded']);

it('withholds the version from a peer that is neither loopback nor private', function (string $peer) {
    $response = test()->get('/up', ['REMOTE_ADDR' => $peer]);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->json('status'))->toBe('up')
        ->and($response->json())->not->toHaveKey('version');
})->with([
    'public ipv4' => '203.0.113.9',
    'unspecified ipv4' => '0.0.0.0',
    'empty peer' => '',
    'malformed peer' => 'not-an-ip',
    'public ipv6' => '2001:db8::1',
    'link-local ipv6' => 'fe80::1',
]);

it('reports the application unhealthy in JSON without disclosing the version', function () {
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

    $response = test()->get('/up', ['X-Forwarded-For' => '203.0.113.9']);

    expect($response->getStatusCode())->toBe(500)
        ->and($response->json('status'))->toBe('down')
        ->and($response->json())->not->toHaveKey('version');
});

it('withholds the version from a tunnel client behind the trusted peer', function () {
    $response = test()->get('/up', [
        'REMOTE_ADDR' => '172.19.0.4',
        'X-Forwarded-For' => '203.0.113.10, 172.19.0.1',
        'X-Forwarded-Proto' => 'https',
    ]);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->json('status'))->toBe('up')
        ->and($response->json())->not->toHaveKey('version');
});
