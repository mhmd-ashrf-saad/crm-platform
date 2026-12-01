<?php

// One timezone everywhere it is declared: deploy/.env.deploy.example shipped Asia/Kolkata while
// .env.example and config/app.php said Africa/Cairo, and nothing failed until CI crossed midnight.

function timezone_from_template(string $relative): string
{
    $source = (string) file_get_contents(base_path($relative));

    expect(preg_match('/^APP_TIMEZONE=(.+)$/m', $source, $matches))
        ->toBe(1, "{$relative} states no APP_TIMEZONE");

    return trim($matches[1]);
}

test('every template and the config default name one timezone', function () {
    expect(timezone_from_template('deploy/.env.deploy.example'))->toBe('Africa/Cairo')
        ->and(timezone_from_template('.env.example'))->toBe('Africa/Cairo')
        ->and((string) file_get_contents(base_path('config/app.php')))
        ->toContain("env('APP_TIMEZONE', 'Africa/Cairo')");
});

test('the admin layouts publish the zone the server rendered its dates in', function () {
    // Both copies: the Brand override replaces the core layout wholesale, so one alone goes unrendered.
    foreach ([
        'packages/Webkul/Admin/src/Resources/views/components/layouts/index.blade.php',
        'packages/Sijilna/Brand/resources/views/admin/components/layouts/index.blade.php',
    ] as $layout) {
        expect((string) file_get_contents(base_path($layout)))
            ->toContain('name="app-timezone"')
            ->toContain("config('app.timezone')");
    }
});
