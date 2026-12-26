<?php

use Symfony\Component\Process\Process;

function localeUsagePackages(): array
{
    return [
        'admin' => 'Admin',
        'google_contact' => 'GoogleContact',
        'installer' => 'Installer',
        'web_form' => 'WebForm',
    ];
}

function localeUsageFlatten(array $data, string $prefix = ''): array
{
    $flat = [];

    foreach ($data as $key => $value) {
        $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
        $flat[$path] = $value;

        if (is_array($value)) {
            $flat += localeUsageFlatten($value, $path);
        }
    }

    return $flat;
}

function localeUsageCatalogues(): array
{
    $catalogues = [];

    foreach (localeUsagePackages() as $namespace => $package) {
        $path = base_path("packages/Webkul/{$package}/src/Resources/lang/en/app.php");

        expect(is_file($path))->toBeTrue("Missing English catalogue at {$path}");

        $catalogues[$namespace] = localeUsageFlatten(require $path);
    }

    return $catalogues;
}

function localeUsageProjectFiles(): array
{
    $process = new Process(['git', '-C', base_path(), 'ls-files', '-z', '--', '*.php']);
    $process->mustRun();

    $files = [];

    foreach (explode("\0", $process->getOutput()) as $path) {
        if ($path === '') {
            continue;
        }

        $segments = array_map('strtolower', explode('/', $path));

        if (array_intersect($segments, ['tests', 'vendor', 'node_modules', 'storage']) !== []) {
            continue;
        }

        if (preg_match('#^packages/Webkul/(Admin|GoogleContact|Installer|WebForm)/src/#', $path)) {
            continue;
        }

        $files[] = $path;
    }

    sort($files);

    return $files;
}

function localeUsageMissingInSource(string $path, string $source, array $catalogues): array
{
    if (! preg_match_all('/(?:\btrans\b|(?<![A-Za-z0-9_])__|@lang)\s*\(\s*([^)\n]*)/', $source, $matches, PREG_OFFSET_CAPTURE)) {
        return [];
    }

    $missing = [];

    foreach ($matches[1] as [$raw, $offset]) {
        $argument = trim($raw);

        if (! preg_match('/^([\'"])([^\'"]+)\1/', $argument, $literal)) {
            continue;
        }

        $key = $literal[2];
        $trailing = trim(substr($argument, strlen($literal[0])));

        if (str_starts_with($trailing, '.') || str_contains($key, '$') || str_contains($key, '{')) {
            continue;
        }

        if (! str_contains($key, '::')) {
            continue;
        }

        [$namespace] = explode('::', $key, 2);

        if (! isset($catalogues[$namespace])) {
            continue;
        }

        $rest = substr($key, strlen($namespace) + 2);

        if (! str_starts_with($rest, 'app.')) {
            continue;
        }

        if (! array_key_exists(substr($rest, 4), $catalogues[$namespace])) {
            $line = substr_count(substr($source, 0, $offset), "\n") + 1;
            $missing[] = sprintf('%s (%s:%d)', $key, $path, $line);
        }
    }

    return array_values(array_unique($missing));
}

it('flags a static key English does not define and skips dynamic keys', function () {
    $catalogues = localeUsageCatalogues();

    $missing = localeUsageMissingInSource('tests/Fixture.php', <<<'PHP'
        <?php
        $ok = trans('admin::app.common.close');
        $missing = __('admin::app.does.not.exist');
        $dynamic = trans('admin::app.leads.' . $field);
        $interpolated = __("admin::app.errors.{$code}.title");
        $other = trans('something.else');
        PHP, $catalogues);

    expect($missing)->toBe(['admin::app.does.not.exist (tests/Fixture.php:3)']);
});

it('resolves every static translation key outside the four Webkul catalogues', function () {
    $catalogues = localeUsageCatalogues();
    $files = localeUsageProjectFiles();
    $missing = [];
    $scannedKeys = 0;

    expect($files)->not->toBeEmpty()
        ->toContain('routes/breadcrumbs.php')
        ->toContain('packages/Sijilna/Ui/src/Support/NavigationConfig.php')
        ->not->toContain('packages/Webkul/Admin/src/Http/Controllers/Quote/QuoteController.php');

    foreach ($files as $path) {
        $source = (string) file_get_contents(base_path($path));

        if (preg_match_all('/(?:\btrans\b|(?<![A-Za-z0-9_])__|@lang)\s*\(\s*([^)\n]*)/', $source, $matches, PREG_OFFSET_CAPTURE)) {
            $scannedKeys += count($matches[1]);
        }

        $missing = array_merge($missing, localeUsageMissingInSource($path, $source, $catalogues));
    }

    expect($scannedKeys)->toBeGreaterThan(0)
        ->and($missing)->toBe([]);
});
