<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Sijilna\Brand\Brand;
use Sijilna\Brand\PrimaryScale;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

uses(DatabaseTransactions::class);

it('derives the exact Direction A primary steps from the house navy', function () {
    expect(PrimaryScale::deriveSteps('#0B3C5D'))->toBe([
        50 => '#F1F7FD',
        100 => '#E0ECF5',
        200 => '#CADDED',
        300 => '#ACC7DF',
        400 => '#87ABC8',
        500 => '#658EB0',
        600 => '#4A7699',
        700 => '#326084',
        800 => '#1F4E71',
        900 => '#0B3C5D',
        950 => '#002843',
    ]);
});

it('derives and stylesheets a valid client anchor', function () {
    $palette = PrimaryScale::resolve('#7a1f1f');

    expect($palette['valid'])->toBeTrue()
        ->and($palette['anchor'])->toBe('#7A1F1F')
        ->and($palette['steps'][900])->toBe('#7A1F1F')
        ->and($palette['steps'][700])->toBe('#A2443F')
        ->and($palette['steps'][800])->toBe('#8E312E')
        ->and($palette['warnings'])->toBe([])
        ->and($palette['css'])->toContain('--sijilna-primary-900-rgb: 122 31 31; /* #7A1F1F */')
        ->and($palette['css'])->toContain('--sijilna-link: #A2443F;')
        ->and($palette['css'])->toContain('--sijilna-action-bg: #8E312E;')
        ->and($palette['css'])->toContain('.dark {')
        ->and($palette['css'])->toContain('--sijilna-header-border: #445162;');
});

it('refuses an anchor below the paper contrast floor', function () {
    $palette = PrimaryScale::resolve('#B07D2B');

    expect($palette['valid'])->toBeFalse()
        ->and($palette['steps'])->toBe([])
        ->and($palette['css'])->toBeNull()
        ->and($palette['warnings'][0])->toContain('contrast against the paper surface');
});

it('refuses a valid anchor whose derived roles fail contrast', function () {
    $palette = PrimaryScale::resolve('#8A5A1A');

    expect($palette['valid'])->toBeFalse()
        ->and($palette['css'])->toBeNull()
        ->and(implode(' ', $palette['warnings']))->toContain('primary-700 (link) on paper');
});

it('serves the shipped stylesheet as a binary file by default', function () {
    config(['sijilna.brand_color_custom' => false]);

    $response = $this->get(route('sijilna.tokens'));

    $response->assertOk();

    expect($response->baseResponse)->toBeInstanceOf(BinaryFileResponse::class)
        ->and(str_ends_with($response->baseResponse->getFile()->getPathname(), 'packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css'))->toBeTrue();

    ob_start();
    $response->baseResponse->sendContent();
    $streamed = ob_get_clean();

    expect($streamed)->toBe(file_get_contents(base_path('packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css')));
});

it('renders the default token reference page without an override panel', function () {
    config(['sijilna.brand_color_custom' => false]);

    $response = $this->actingAs(getDefaultAdmin(), 'user')->get(route('sijilna.tokens.reference'));

    $response->assertOk();

    expect($response->getContent())->toContain('Sijilna design tokens')
        ->and($response->getContent())->not->toContain('Per-client palette override');
});

it('appends the per-client palette to the stylesheet and token page', function () {
    $base = file_get_contents(base_path('packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css'));

    config(['sijilna.brand_color' => '#7A1F1F', 'sijilna.brand_color_custom' => true]);

    $stylesheet = $this->get(route('sijilna.tokens'));
    $stylesheet->assertOk();

    $content = $stylesheet->getContent();

    expect(str_starts_with($content, $base))->toBeTrue()
        ->and($content)->toContain('--sijilna-primary-900-rgb: 122 31 31;')
        ->and($content)->toContain('--sijilna-link: #A2443F;')
        ->and($content)->toContain('--sijilna-action-bg: #8E312E;')
        ->and($content)->toContain('.dark {');

    $page = $this->actingAs(getDefaultAdmin(), 'user')->get(route('sijilna.tokens.reference'));
    $page->assertOk();

    expect($page->getContent())->toContain('Per-client palette override')
        ->and($page->getContent())->toContain('SIJILNA_BRAND_PRIMARY_COLOR=#7A1F1F')
        ->and($page->getContent())->toContain('#A2443F');
});

it('keeps the house stylesheet and page when the derivation is unsafe', function () {
    $base = file_get_contents(base_path('packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css'));

    config(['sijilna.brand_color' => '#8A5A1A', 'sijilna.brand_color_custom' => true]);

    $stylesheet = $this->get(route('sijilna.tokens'));
    $stylesheet->assertOk();

    $content = $stylesheet->baseResponse instanceof BinaryFileResponse
        ? file_get_contents($stylesheet->baseResponse->getFile()->getPathname())
        : $stylesheet->getContent();

    expect($content)->toBe($base)
        ->and($content)->not->toContain('#8A5A1A');

    $page = $this->actingAs(getDefaultAdmin(), 'user')->get(route('sijilna.tokens.reference'));
    $page->assertOk();

    expect($page->getContent())->not->toContain('Per-client palette override');
});

it('derives the boot-time brand colour and token version from the configured primary colour', function () {
    $key = 'SIJILNA_BRAND_PRIMARY_COLOR';
    $backup = [getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null];

    $version = (string) filemtime(base_path('packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css'));

    try {
        foreach ([
            '#7A1F1F' => [
                'color' => '#7A1F1F',
                'custom' => true,
                'tokens_version' => $version.'-'.substr(md5(PrimaryScale::resolve('#7A1F1F')['css']), 0, 8),
            ],
            '#8A5A1A' => [
                'color' => Brand::PRIMARY_COLOR,
                'custom' => false,
                'tokens_version' => $version,
            ],
        ] as $anchor => $expected) {
            $_ENV[$key] = $anchor;
            $_SERVER[$key] = $anchor;
            putenv("{$key}={$anchor}");

            $this->refreshApplication();

            expect(config('sijilna.brand_color'))->toBe($expected['color'])
                ->and(config('sijilna.brand_color_custom'))->toBe($expected['custom'])
                ->and(config('sijilna.tokens_version'))->toBe($expected['tokens_version']);
        }
    } finally {
        if ($backup[0] === false) {
            putenv($key);
        } else {
            putenv("{$key}={$backup[0]}");
        }

        if ($backup[1] === null) {
            unset($_ENV[$key]);
        } else {
            $_ENV[$key] = $backup[1];
        }

        if ($backup[2] === null) {
            unset($_SERVER[$key]);
        } else {
            $_SERVER[$key] = $backup[2];
        }
    }
});

it('emits the per-client palette as the Twenty accent family in its own stylesheet', function () {
    $palette = PrimaryScale::resolve('#7a1f1f');

    expect($palette['valid'])->toBeTrue()
        ->and($palette['accent_css'])->toContain('--t-accent-accent9: #7A1F1F;')
        ->and($palette['accent_css'])->toContain('--t-accent-accent1:')
        ->and($palette['accent_css'])->toContain('--t-accent-accent12:')
        ->and($palette['accent_css'])->toContain(':root, .light {')
        ->and($palette['accent_css'])->toContain('.dark {')
        ->and($palette['accent_css'])->not->toContain('--t-tag-')
        ->and($palette['accent_css'])->not->toContain('--t-background-')
        ->and($palette['accent_css'])->not->toContain('--sijilna-');
});

it('refuses the accent family on the same contrast failure as the token ramp', function () {
    $palette = PrimaryScale::resolve('#8A5A1A');

    expect($palette['valid'])->toBeFalse()
        ->and($palette['accent_css'])->toBeNull();
});

it('serves the accent stylesheet separately, empty when no override or refused', function () {
    config(['sijilna.brand_color' => '#7A1F1F', 'sijilna.brand_color_custom' => true]);
    $accent = $this->get(route('sijilna.accent'));
    $accent->assertOk();
    expect($accent->getContent())->toContain('--t-accent-accent9: #7A1F1F;')
        ->and($accent->getContent())->toContain('.dark {');

    config(['sijilna.brand_color' => '#8A5A1A', 'sijilna.brand_color_custom' => true]);
    $refused = $this->get(route('sijilna.accent'));
    $refused->assertOk();
    expect($refused->getContent())->not->toContain('--t-accent-accent9');

    config(['sijilna.brand_color' => Brand::PRIMARY_COLOR, 'sijilna.brand_color_custom' => false]);
    $house = $this->get(route('sijilna.accent'));
    $house->assertOk();
    expect($house->getContent())->not->toContain('--t-accent-accent9');
});

it('links the accent stylesheet after the Ui stylesheet on admin pages', function () {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get(route('admin.dashboard.index'));

    $response->assertOk();

    $html = $response->getContent();
    $ui = strpos($html, 'sijilna-ui/build/ui.css');
    $accent = strpos($html, 'sijilna/assets/sijilna-accent.css');

    expect($ui)->not->toBeFalse()
        ->and($accent)->not->toBeFalse()
        ->and($accent)->toBeGreaterThan($ui);
});

it('loads the Ui stylesheet before the accent link and row-height style on island pages', function () {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get(route('admin.settings.warehouses.index'));

    $response->assertOk();

    $html = $response->getContent();

    $ui = strpos($html, 'sijilna-ui/build/ui.css');
    $accent = strpos($html, 'sijilna/assets/sijilna-accent.css');
    $rowHeight = strpos($html, '--sijilna-ui-row-height:');

    expect(substr_count($html, 'sijilna-ui/build/ui.css'))->toBe(1)
        ->and($ui)->not->toBeFalse()
        ->and($accent)->not->toBeFalse()
        ->and($rowHeight)->not->toBeFalse()
        ->and($ui)->toBeLessThan($accent)
        ->and($accent)->toBeLessThan($rowHeight);
});
