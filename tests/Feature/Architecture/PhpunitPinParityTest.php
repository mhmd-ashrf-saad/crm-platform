<?php

function phpunitPinNodes(string $tag): array
{
    $xml = simplexml_load_file(base_path('phpunit.xml'));

    expect($xml)->not->toBeFalse('phpunit.xml could not be parsed');

    $nodes = [];

    foreach ($xml->php->{$tag} as $node) {
        $nodes[(string) $node['name']] = [
            'value' => (string) $node['value'],
            'force' => (string) $node['force'],
        ];
    }

    ksort($nodes);

    return $nodes;
}

it('pins the same env and server names with matching forced values', function () {
    $env = phpunitPinNodes('env');
    $server = phpunitPinNodes('server');

    expect(array_keys($env))->toBe(array_keys($server), 'env and server pin names differ');

    foreach ($env as $name => $pin) {
        expect($server[$name]['value'] ?? null)->toBe($pin['value'], "{$name} server value differs from env value")
            ->and($pin['force'])->toBe('true', "{$name} env pin is not forced")
            ->and($server[$name]['force'] ?? null)->toBe('true', "{$name} server pin is not forced");
    }
});

it('pins the test database, array cache and session, sync queue and array mailer in both forms', function () {
    $env = phpunitPinNodes('env');
    $server = phpunitPinNodes('server');

    $pins = [
        'DB_CONNECTION' => 'mysql',
        'DB_HOST' => '127.0.0.1',
        'DB_PORT' => '3306',
        'DB_DATABASE' => 'sijilna_test',
        'CACHE_DRIVER' => 'array',
        'SESSION_DRIVER' => 'array',
        'QUEUE_CONNECTION' => 'sync',
        'MAIL_MAILER' => 'array',
    ];

    foreach ($pins as $name => $value) {
        expect($env[$name]['value'] ?? null)->toBe($value, "{$name} is not pinned in env")
            ->and($server[$name]['value'] ?? null)->toBe($value, "{$name} is not pinned in server");
    }
});
