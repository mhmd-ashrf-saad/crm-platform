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
    $attribute = defined('Pdo\Mysql::ATTR_SSL_CA')
        ? constant('Pdo\Mysql::ATTR_SSL_CA')
        : constant('PDO::MYSQL_ATTR_SSL_CA');

    // Reflection reads PDO's constant without the 8.5 deprecation the fetch emits.
    $pdoKey = (new ReflectionClassConstant(PDO::class, 'MYSQL_ATTR_SSL_CA'))->getValue();

    // PDO's CA attribute is 1009 before 8.5 and 1008 from 8.5 on.
    expect($pdoKey)->toBeIn([1008, 1009])
        ->and($attribute)->toBe($pdoKey);

    putenv('MYSQL_ATTR_SSL_CA=/etc/ssl/ca.pem');

    try {
        $config = require config_path('database.php');
    } finally {
        putenv('MYSQL_ATTR_SSL_CA');
    }

    expect($config['connections']['mysql']['options'])->toBe([$attribute => '/etc/ssl/ca.pem'])
        ->and($config['connections']['mariadb']['options'])->toBe([$attribute => '/etc/ssl/ca.pem']);
});
