<?php

function localeParityPackages(): array
{
    return [
        'Admin' => 'admin',
        'GoogleContact' => 'google_contact',
        'Installer' => 'installer',
        'WebForm' => 'web_form',
    ];
}

function localeParityLangDir(string $package): string
{
    return base_path("packages/Webkul/{$package}/src/Resources/lang");
}

function localeParityLoad(string $package, string $locale): array
{
    return require localeParityLangDir($package)."/{$locale}/app.php";
}

function localeParityLocales(string $package): array
{
    $dir = localeParityLangDir($package);
    $locales = [];

    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry !== 'en' && is_file("{$dir}/{$entry}/app.php")) {
            $locales[] = $entry;
        }
    }

    sort($locales);

    return $locales;
}

function localeParityFlatten(array $data, string $prefix = ''): array
{
    $flat = [];

    foreach ($data as $key => $value) {
        $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

        if (is_array($value)) {
            $flat += localeParityFlatten($value, $path);
        } else {
            $flat[$path] = (string) $value;
        }
    }

    return $flat;
}

function localeParityFlattenWithArrays(array $data, string $prefix = ''): array
{
    $flat = [];

    foreach ($data as $key => $value) {
        $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

        $flat[$path] = $value;

        if (is_array($value)) {
            $flat += localeParityFlattenWithArrays($value, $path);
        }
    }

    return $flat;
}

it('rejects locale keys English does not define', function () {
    $problems = [];

    foreach (array_keys(localeParityPackages()) as $package) {
        $base = localeParityFlatten(localeParityLoad($package, 'en'));

        foreach (localeParityLocales($package) as $locale) {
            $keys = localeParityFlatten(localeParityLoad($package, $locale));
            $unknown = array_diff_key($keys, $base);

            if ($unknown !== []) {
                $problems[] = sprintf(
                    '%s/%s: %d unknown - %s',
                    $package,
                    $locale,
                    count($unknown),
                    implode(', ', array_slice(array_keys($unknown), 0, 10))
                );
            }
        }
    }

    expect($problems)->toBe([]);
});

it('resolves an omitted key from the English catalogue', function () {
    app('translator')->getLoader()->addNamespace('p6fallback', base_path('tests/Fixtures/lang-fallback'));

    $previousLocale = app()->getLocale();

    try {
        app()->setLocale('xx');

        expect(config('app.fallback_locale'))->toBe('en')
            ->and(trans('p6fallback::app.greeting'))->toBe('Hello from the English catalogue')
            ->and(trans('p6fallback::app.nested.only_in_english'))->toBe('English fallback value')
            ->and(trans('p6fallback::app.present_in_locale'))->toBe('Translated in xx');

        app()->setLocale('zz');

        expect(trans('admin::app.common.close'))->toBe('Close');
    } finally {
        app()->setLocale($previousLocale);
    }
});

it('fails when a locale carries an untranslated English phrase', function () {
    $backlog = [];

    $shared = array_fill_keys([
        'sku', 'json', 'url', 'id', 'api', 'pdf', 'csv', 'xml', 'html', 'email',
        'general', 'total', 'subtotal', 'error', 'color', 'post', 'put', 'webhook',
        'webhooks', 'roles', 'global', 'individual', 'leads', 'png, jpeg, jpg',
        'mp4, webm, mkv', 'x-www-form-urlencoded',
    ], true);

    $properNouns = '/^(magic ai|google contacts|deepseek|gemini|gpt-|grok|llama|claude|openai|euro \(eur\)|data transfer)/i';

    $problems = [];

    foreach (array_keys(localeParityPackages()) as $package) {
        $base = localeParityFlatten(localeParityLoad($package, 'en'));

        foreach (localeParityLocales($package) as $locale) {
            $keys = localeParityFlatten(localeParityLoad($package, $locale));
            $untranslated = [];

            foreach ($base as $key => $english) {
                if (! array_key_exists($key, $keys)) {
                    continue;
                }

                if ($keys[$key] !== $english) {
                    continue;
                }

                if (
                    ! preg_match('/[a-z]/i', $english)
                    || isset($shared[strtolower($english)])
                    || preg_match($properNouns, $english)
                ) {
                    continue;
                }

                $withoutPlaceholders = trim(preg_replace('/:\w+/', '', $english));

                if (count(preg_split('/\s+/', $withoutPlaceholders)) > 1) {
                    $untranslated[] = $key;
                }
            }

            $name = "{$package}/{$locale}";
            $allowed = $backlog[$name] ?? 0;

            if (count($untranslated) > $allowed) {
                $problems[] = sprintf(
                    '%s: %d phrases still in English, %d allowed - %s',
                    $name,
                    count($untranslated),
                    $allowed,
                    implode(', ', array_map(
                        fn ($key) => "{$key} (\"{$base[$key]}\")",
                        array_slice($untranslated, 0, 10)
                    ))
                );
            }

            if (count($untranslated) < $allowed) {
                $problems[] = sprintf(
                    '%s: down to %d phrases from %d - lower its entry in BACKLOG',
                    $name,
                    count($untranslated),
                    $allowed
                );
            }
        }
    }

    expect($problems)->toBe([]);
});

it('references only keys the English catalogue defines', function () {
    $packages = localeParityPackages();
    $namespaces = array_flip($packages);

    $english = [];

    foreach ($packages as $package => $namespace) {
        $english[$namespace] = localeParityFlattenWithArrays(localeParityLoad($package, 'en'));
    }

    $scanned = 0;
    $skippedDynamic = 0;
    $skippedOther = 0;
    $missing = [];

    foreach ($packages as $package => $namespace) {
        $root = base_path("packages/Webkul/{$package}/src");
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.php')) {
                continue;
            }

            $source = file_get_contents($file->getPathname());

            if (! preg_match_all('/(?:\btrans\b|(?<![A-Za-z0-9_])__|@lang)\s*\(\s*([^)\n]*)/', $source, $matches, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            foreach ($matches[1] as [$raw, $offset]) {
                $argument = trim($raw);
                $line = substr_count(substr($source, 0, $offset), "\n") + 1;

                if (! preg_match('/^([\'"])([^\'"]+)\1/', $argument, $literal)) {
                    if ($argument !== '' && ! preg_match('/^[\'"]/', $argument)) {
                        $skippedDynamic++;
                    }

                    continue;
                }

                $key = $literal[2];
                $trailing = trim(substr($argument, strlen($literal[0])));

                if (str_starts_with($trailing, '.') || str_contains($key, '$') || str_contains($key, '{')) {
                    $skippedDynamic++;

                    continue;
                }

                if (! str_contains($key, '::')) {
                    $skippedOther++;

                    continue;
                }

                [$keyNamespace] = explode('::', $key, 2);

                if (! isset($namespaces[$keyNamespace])) {
                    $skippedOther++;

                    continue;
                }

                $rest = substr($key, strlen($keyNamespace) + 2);

                if (! str_starts_with($rest, 'app.')) {
                    $skippedOther++;

                    continue;
                }

                $lookup = substr($rest, 4);
                $scanned++;

                if (! array_key_exists($lookup, $english[$keyNamespace])) {
                    $missing[] = sprintf('%s::%s (%s:%d)', $keyNamespace, $lookup, $file->getPathname(), $line);
                }
            }
        }
    }

    expect($scanned)->toBeGreaterThan(0)
        ->and($missing)->toBe([]);
});
