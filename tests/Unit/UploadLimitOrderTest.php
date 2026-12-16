<?php

function uploadLimitBytes(string $value): int
{
    $value = trim($value);

    if (preg_match('/^(\d+)\s*([KMG])?$/i', $value, $m) !== 1) {
        throw new InvalidArgumentException("Unrecognised size value: {$value}");
    }

    $multiplier = match (strtoupper($m[2] ?? '')) {
        'K' => 1024,
        'M' => 1024 ** 2,
        'G' => 1024 ** 3,
        default => 1,
    };

    return (int) $m[1] * $multiplier;
}

function uploadIniValue(string $path, string $key): string
{
    $contents = file_get_contents($path);

    expect($contents)->not->toBeFalse();

    expect(preg_match('/^'.preg_quote($key, '/').'\s*=\s*(\S+)\s*$/m', $contents, $m))->toBe(1, "{$key} is not set in {$path}");

    return $m[1];
}

it('keeps post_max_size above upload_max_filesize and above the application ceiling in the container', function () {
    $root = dirname(__DIR__, 2);

    $uploadMax = uploadLimitBytes(uploadIniValue($root.'/deploy/docker/php.ini', 'upload_max_filesize'));
    $postMax = uploadLimitBytes(uploadIniValue($root.'/deploy/docker/php.ini', 'post_max_size'));

    $uploadsConfig = file_get_contents($root.'/packages/Webkul/Core/src/Config/uploads.php');
    expect(preg_match("/'max_size_kb'\\s*=>\\s*\\(int\\)\\s*env\\('UPLOAD_MAX_SIZE_KB',\\s*(\\d+)\\)/", $uploadsConfig, $m))->toBe(1);
    $appCeilingBytes = (int) $m[1] * 1024;

    expect($postMax)->toBeGreaterThan($uploadMax)
        ->and($postMax)->toBeGreaterThan($appCeilingBytes)
        ->and($uploadMax)->toBeGreaterThanOrEqual($appCeilingBytes);
});

it('keeps nginx client_max_body_size at or above the container post_max_size', function () {
    $root = dirname(__DIR__, 2);

    $postMax = uploadLimitBytes(uploadIniValue($root.'/deploy/docker/php.ini', 'post_max_size'));

    $nginx = file_get_contents($root.'/deploy/docker/nginx.conf');
    expect(preg_match('/client_max_body_size\s+(\S+);/', $nginx, $m))->toBe(1);

    expect(uploadLimitBytes($m[1]))->toBeGreaterThanOrEqual($postMax);
});
