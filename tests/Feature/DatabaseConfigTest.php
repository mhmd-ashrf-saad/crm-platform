<?php

test('the database config loads without a deprecation', function () {
    $deprecations = [];

    set_error_handler(function (int $level, string $message) use (&$deprecations) {
        $deprecations[] = $message;

        return true;
    }, E_DEPRECATED);

    try {
        require config_path('database.php');
    } finally {
        restore_error_handler();
    }

    expect($deprecations)->toBe([]);
});

test('a configured SSL CA reaches both connection option maps', function () {
    putenv('MYSQL_ATTR_SSL_CA=/etc/ssl/ca.pem');

    try {
        $config = require config_path('database.php');
    } finally {
        putenv('MYSQL_ATTR_SSL_CA');
    }

    // 1008 is the attribute key PDO reads the SSL CA from.
    expect($config['connections']['mysql']['options'])->toBe([1008 => '/etc/ssl/ca.pem'])
        ->and($config['connections']['mariadb']['options'])->toBe([1008 => '/etc/ssl/ca.pem']);
});
