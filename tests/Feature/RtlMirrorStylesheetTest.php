<?php

/**
 * Guards the Arabic RTL pass (bead crm-7qu.16): the stylesheets we own declare directions with
 * logical properties, every mirror rule is scoped to `html[dir="rtl"]`, and every physical
 * direction utility a core view carries has either a mirror rule or a recorded reason it must
 * not be mirrored.
 */
function rtlStripComments(string $css): string
{
    return preg_replace('#/\*.*?\*/#s', '', $css);
}

function rtlMirrorBlock(): string
{
    $css = file_get_contents(base_path('packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css'));

    $start = strpos($css, 'RTL MIRROR (bead crm-7qu.16');

    expect($start)->not->toBeFalse();

    return substr($css, strrpos(substr($css, 0, $start), '/*'));
}

/** Bare physical direction utilities in the core views that are deliberately not mirrored. */
function rtlUnmirroredUtilities(): array
{
    return [
        // Centring and both-edge pins mirror to themselves or lose their meaning if flipped.
        'left-1/2',
        'left-[6px]',
        'right-[6px]',
        'translate-x-0',
        // The drawer and modal header's physical right reserve for their close control, which
        // those two components pin to the physical right in both directions.
        'pr-10',
    ];
}

it('declares no physical direction property in app.css or the token stylesheet', function () {
    $physical = '/(?<![\w-])(margin-left|margin-right|padding-left|padding-right|border-(left|right)(-width|-color|-style)?|left|right|border-(top|bottom)-(left|right)-radius)\s*:/';

    foreach ([
        'packages/Webkul/Admin/src/Resources/assets/css/app.css',
        'packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css',
    ] as $file) {
        $css = rtlStripComments(file_get_contents(base_path($file)));

        expect(preg_match_all($physical, $css))->toBe(0, $file.' declares a physical direction property');

        expect(preg_match_all('/(?<![\w-])text-align\s*:\s*(left|right)\b/', $css))->toBe(0, $file.' aligns text physically');
        expect(preg_match_all('/(?<![\w-])float\s*:\s*(left|right)\b/', $css))->toBe(0, $file.' floats physically');
    }
});

it('scopes every mirror rule to html[dir="rtl"]', function () {
    $block = rtlStripComments(rtlMirrorBlock());

    preg_match_all('/([^{}]+)\{/', $block, $matches);

    $selectors = array_filter(array_map('trim', $matches[1]), fn ($s) => ! str_starts_with($s, '@media'));

    expect($selectors)->not->toBeEmpty();

    foreach ($selectors as $selector) {
        expect($selector)->toStartWith('html[dir="rtl"]');
    }
});

it('mirrors every bare physical direction utility the core views carry', function () {
    $block = rtlMirrorBlock();
    $skipped = rtlUnmirroredUtilities();

    $families = '/^(ml|mr|pl|pr)-|^(text-left|text-right)$|^(left|right)-|^float-(left|right)$|^!?rounded-[lr]($|-)|^border-[lr]($|-)|^space-x-|^translate-x-|^bg-gradient-to-/';

    $views = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(realpath(base_path('packages/Webkul/Admin/src/Resources/views')))
    );

    $bare = [];

    foreach ($views as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        preg_match_all('/class="([^"]*)"/', file_get_contents($file->getPathname()), $attributes);

        foreach ($attributes[1] as $attribute) {
            foreach (preg_split('/\s+/', $attribute) as $token) {
                if ($token === '' || str_contains($token, ':')) {
                    continue;
                }

                if (preg_match($families, $token)) {
                    $bare[$token] = true;
                }
            }
        }
    }

    expect(count($bare))->toBeGreaterThan(20);

    $missing = [];

    foreach (array_keys($bare) as $token) {
        if (in_array($token, $skipped, true)) {
            continue;
        }

        if (! str_contains($block, '[class~="'.$token.'"]')) {
            $missing[] = $token;
        }
    }

    expect($missing)->toBe([], 'These bare physical utilities have no RTL mirror rule: '.implode(', ', $missing));
});

it('keeps app.css physical-free while placing the select arrow per direction', function () {
    $css = rtlStripComments(file_get_contents(base_path('packages/Webkul/Admin/src/Resources/assets/css/app.css')));

    expect($css)->toContain('[dir="rtl"] .custom-select')
        ->and($css)->toContain('inset-inline-end')
        ->and($css)->toContain('border-inline-end')
        ->and($css)->toContain('border-end-start-radius');
});
