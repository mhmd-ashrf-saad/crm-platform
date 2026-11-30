<?php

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
