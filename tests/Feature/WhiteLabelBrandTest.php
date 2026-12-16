<?php

use Illuminate\Support\Facades\Storage;
use Sijilna\Brand\Brand;

/**
 * Per-client white-label configuration for crm-xj8.
 *
 * A client instance must be re-brandable by configuration alone — product
 * name, primary colour, logo and favicon — with no code edit, and an
 * invalid client value must fail safe to the complete house brand for
 * that field (never half-branded, never unstyled). The resolution rules
 * live in `Brand::resolveClientBrand()`; the provider feeds it the
 * `SIJILNA_BRAND_*` environment values and publishes the result as the
 * `sijilna.*` config the admin layouts, login, PDFs and mail already
 * read. These cases pin the resolver's three fail-safe shapes (absent,
 * malformed, low-contrast), the asset-path guard, and the mail chrome
 * following a configured client logo while an unconfigured instance
 * keeps the house wordmark.
 */
function whiteLabelExistingPaths(): array
{
    return ['client/logo.png', 'client/favicon.png'];
}

function whiteLabelResolve(array $raw): array
{
    $existing = whiteLabelExistingPaths();

    return Brand::resolveClientBrand($raw, fn (string $path): bool => in_array($path, $existing, true));
}

it('keeps the complete house brand when nothing is configured', function () {
    $resolved = whiteLabelResolve([]);

    expect($resolved['name'])->toBeNull()
        ->and($resolved['primary_color'])->toBe(Brand::PRIMARY_COLOR)
        ->and($resolved['primary_color_custom'])->toBeFalse()
        ->and($resolved['logo_path'])->toBe(Brand::PUBLISHED_LOGO_PATH)
        ->and($resolved['logo_custom'])->toBeFalse()
        ->and($resolved['favicon_path'])->toBe(Brand::PUBLISHED_FAVICON_PATH)
        ->and($resolved['warnings'])->toBe([]);
});

it('accepts a complete valid client brand from configuration alone', function () {
    $resolved = whiteLabelResolve([
        'name' => 'Acme CRM',
        'name_ar' => 'أكمي',
        'primary_color' => '#7a1f1f',
        'logo_path' => 'client/logo.png',
        'favicon_path' => 'client/favicon.png',
        'tagline_en' => 'Acme keeps deals straight.',
        'tagline_ar' => 'أكمي ينظم الصفقات.',
    ]);

    expect($resolved['name'])->toBe('Acme CRM')
        ->and($resolved['name_ar'])->toBe('أكمي')
        ->and($resolved['primary_color'])->toBe('#7A1F1F')
        ->and($resolved['primary_color_custom'])->toBeTrue()
        ->and($resolved['logo_path'])->toBe('client/logo.png')
        ->and($resolved['logo_custom'])->toBeTrue()
        ->and($resolved['favicon_path'])->toBe('client/favicon.png')
        ->and($resolved['tagline_en'])->toBe('Acme keeps deals straight.')
        ->and($resolved['warnings'])->toBe([]);
});

it('expands a short hex client colour', function () {
    $resolved = whiteLabelResolve(['primary_color' => '#803']);

    expect($resolved['primary_color'])->toBe('#880033')
        ->and($resolved['primary_color_custom'])->toBeTrue();
});

it('falls back to the house colour for a malformed colour', function () {
    $resolved = whiteLabelResolve(['primary_color' => 'navy-blue']);

    expect($resolved['primary_color'])->toBe(Brand::PRIMARY_COLOR)
        ->and($resolved['primary_color_custom'])->toBeFalse()
        ->and($resolved['warnings'])->toHaveCount(1);
});

it('refuses a client colour below the contrast floor against the paper surface', function () {
    // #FFFF00 measures about 1.07:1 against the #FAF7F1 paper — unreadable
    // as text and as a filled control, so it must never reach a surface.
    $resolved = whiteLabelResolve(['primary_color' => '#FFFF00']);

    expect($resolved['primary_color'])->toBe(Brand::PRIMARY_COLOR)
        ->and($resolved['warnings'])->toHaveCount(1);

    expect(Brand::contrastRatio('#FFFF00', Brand::PAPER_COLOR))->toBeLessThan(Brand::MIN_BRAND_CONTRAST);
});

it('measures the WCAG contrast endpoints', function () {
    expect(Brand::contrastRatio('#000000', '#FFFFFF'))->toBeGreaterThan(20.9)
        ->and(Brand::contrastRatio('#0B3C5D', '#0B3C5D'))->toBe(1.0)
        ->and(Brand::normalizeHexColor('#0b3c5d'))->toBe('#0B3C5D')
        ->and(Brand::normalizeHexColor('0B3C5D'))->toBeNull();
});

it('falls back to the house logo for a missing file or a traversal path', function () {
    $missing = whiteLabelResolve(['logo_path' => 'client/absent.png']);
    $traversal = whiteLabelResolve(['logo_path' => '../outside.png', 'favicon_path' => '/etc/passwd.png']);

    expect($missing['logo_path'])->toBe(Brand::PUBLISHED_LOGO_PATH)
        ->and($missing['logo_custom'])->toBeFalse()
        ->and($missing['warnings'])->toHaveCount(1)
        ->and($traversal['logo_path'])->toBe(Brand::PUBLISHED_LOGO_PATH)
        ->and($traversal['favicon_path'])->toBe(Brand::PUBLISHED_FAVICON_PATH)
        ->and($traversal['warnings'])->toHaveCount(2);
});

it('rejects a product name carrying markup', function () {
    $resolved = whiteLabelResolve(['name' => '<script>alert(1)</script>']);

    expect($resolved['name'])->toBeNull()
        ->and($resolved['warnings'])->toHaveCount(1);
});

it('keeps every other field house-branded when one field is rejected', function () {
    $resolved = whiteLabelResolve([
        'name' => 'Acme CRM',
        'primary_color' => 'not-a-colour',
        'logo_path' => 'client/logo.png',
    ]);

    expect($resolved['name'])->toBe('Acme CRM')
        ->and($resolved['primary_color'])->toBe(Brand::PRIMARY_COLOR)
        ->and($resolved['logo_path'])->toBe('client/logo.png')
        ->and($resolved['logo_custom'])->toBeTrue()
        ->and($resolved['warnings'])->toHaveCount(1);
});

it('shows the configured client logo and name in outgoing mail', function () {
    Storage::fake('public');

    config([
        'sijilna.logo_custom' => true,
        'sijilna.logo_path' => 'client/logo.png',
        'app.name' => 'Acme CRM',
    ]);

    $html = view('admin::emails.layout', ['slot' => 'Body'])->render();

    expect($html)->toContain('/storage/client/logo.png')
        ->and($html)->toContain('alt="Acme CRM"')
        ->and($html)->not->toContain('sijilna-wordmark');
});

it('keeps the house wordmark in outgoing mail when no client logo is configured', function () {
    config([
        'sijilna.logo_custom' => false,
        'app.name' => 'Sijilna',
    ]);

    $html = view('admin::emails.layout', ['slot' => 'Body'])->render();

    expect($html)->toContain('sijilna/asset/sijilna-wordmark')
        ->and($html)->toContain('alt="Sijilna"');
});
