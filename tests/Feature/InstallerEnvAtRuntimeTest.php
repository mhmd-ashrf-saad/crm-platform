<?php

use Webkul\Installer\Console\Commands\Installer;

// The matcher used to test whether a requested key was a substring of the line's key, so a short
// .env key shadowed every longer one and a line without "=" raised an undefined-index error.
function installerEnvAtRuntime(string $key, ?string $path = null): string|bool
{
    $method = new ReflectionMethod(Installer::class, 'getEnvAtRuntime');

    return $method->invoke(null, $key, $path);
}

function installerEnvFixture(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'env');

    file_put_contents($path, $contents);

    return $path;
}

it('resolves a key by exact name rather than by substring', function () {
    $path = installerEnvFixture("APP=shadow\nAPP_URL=http://real.test\n");

    try {
        expect(installerEnvAtRuntime('APP_URL', $path))->toBe('http://real.test')
            ->and(installerEnvAtRuntime('APP_ENV', $path))->toBeFalse()
            ->and(installerEnvAtRuntime('APP', $path))->toBe('shadow');
    } finally {
        unlink($path);
    }
});

it('skips a line that carries no equals sign', function () {
    $path = installerEnvFixture("APP_URL\n");

    try {
        expect(installerEnvAtRuntime('APP_URL', $path))->toBeFalse();
    } finally {
        unlink($path);
    }
});

it('still resolves every APP_ setting from the real .env', function () {
    $keys = ['APP_ENV', 'APP_NAME', 'APP_URL', 'APP_TIMEZONE', 'APP_LOCALE', 'APP_CURRENCY'];

    $lines = [];

    foreach (file(base_path('.env')) as $line) {
        [$name, $value] = array_pad(explode('=', preg_replace('/\s+/', '', $line), 2), 2, null);

        if (in_array($name, $keys, true)) {
            $lines[$name] = $value;
        }
    }

    foreach ($keys as $key) {
        expect(installerEnvAtRuntime($key))->toBe($lines[$key]);
    }
});
