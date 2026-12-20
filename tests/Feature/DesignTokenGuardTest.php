<?php

/**
 * Guards the design-token layer (bead crm-7qu.18, slice 8): a new hardcoded colour literal outside
 * `packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css` fails the build, while the
 * exceptions measured when the guard landed stay allowed at their recorded counts and may shrink.
 *
 * The scanner is tests/Support/design-token-guard.php, shared with scripts/design-token-guard.php
 * so the baseline writer and this assertion cannot drift. No DB, no browser: no RefreshDatabase
 * here, and the whole file should stay well under a second.
 *
 * Baseline: tests/Fixtures/design-token-baseline.json. Regenerate with:
 *   php scripts/design-token-guard.php --write-baseline
 */

require_once __DIR__.'/../Support/design-token-guard.php';

function designTokenGuardBaselinePath(): string
{
    return base_path('tests/Fixtures/design-token-baseline.json');
}

/** @return array<string, mixed> */
function designTokenGuardBaseline(): array
{
    $path = designTokenGuardBaselinePath();

    expect(is_file($path))->toBeTrue("Design-token baseline missing at {$path}");

    $decoded = json_decode((string) file_get_contents($path), true);

    expect($decoded)->toBeArray('Design-token baseline is not valid JSON object.');

    return $decoded;
}

/** @return list<string> */
function designTokenGuardMapped(): array
{
    return designTokenGuardMappedFamilies(base_path(DESIGN_TOKEN_GUARD_TAILWIND_CONFIG));
}

it('scans the three view roots and committed stylesheets, and no colour literal grows past the baseline', function () {
    $root = base_path();
    $mapped = designTokenGuardMapped();
    $scan = designTokenGuardScan($root, $mapped);
    $baseline = designTokenGuardBaseline();

    expect($mapped)->toContain('gray', 'slate', 'neutral', 'blue', 'sky', 'cyan', 'green', 'red', 'rose', 'orange', 'yellow', 'pink', 'purple', 'violet', 'lime');

    $unmapped = designTokenGuardUnmappedFamilies($mapped);

    expect($unmapped)->toContain('emerald', 'amber', 'zinc');
    expect($unmapped)->not->toContain('pink');
    expect($unmapped)->not->toContain('violet');

    // The inventory is asserted so a wrong path or a skipped extension cannot pass by scanning nothing.
    expect(count($scan['view_files']))->toBeGreaterThan(250);
    expect($scan['view_files'])->toContain(
        'packages/Webkul/Admin/src/Resources/views/dashboard/index/total-leads.blade.php',
        'packages/Sijilna/Brand/resources/views/design/tokens.blade.php',
        'packages/Webkul/WebForm/src/Resources/views/components/flash-group/item.blade.php',
        'packages/Sijilna/Ui/resources/views/components/island.blade.php',
        'packages/Sijilna/Ui/resources/js/components/SijilnaRecordTable.vue',
    );

    expect($scan['stylesheets'])->toContain(
        'packages/Webkul/Admin/src/Resources/assets/css/app.css',
        'packages/Webkul/Installer/src/Resources/assets/css/app.css',
        'packages/Webkul/WebForm/src/Resources/assets/css/app.css',
        'docs/sales/html/print.css',
        'packages/Sijilna/Ui/resources/assets/css/components.css',
        'packages/Sijilna/Ui/resources/assets/css/twenty-tokens.css',
    );
    expect($scan['stylesheets'])->not->toContain(DESIGN_TOKEN_GUARD_STYLESHEET);

    foreach ($scan['stylesheets'] as $stylesheet) {
        expect($stylesheet)->not->toMatch('~^public/.+/build/~');
    }

    expect(array_keys($baseline['patterns']))->toEqualCanonicalizing(DESIGN_TOKEN_GUARD_PATTERNS);

    $reasons = $baseline['reasons'] ?? [];
    $violations = [];

    foreach (DESIGN_TOKEN_GUARD_PATTERNS as $pattern) {
        $allowed = $baseline['patterns'][$pattern] ?? [];
        $actual = $scan['counts'][$pattern] ?? [];

        foreach ($actual as $path => $count) {
            $ceiling = (int) ($allowed[$path] ?? 0);

            if ($count > $ceiling) {
                $violations[] = sprintf('%s: %s has %d, baseline allows %d (+%d)', $pattern, $path, $count, $ceiling, $count - $ceiling);
            }

            if (trim((string) ($reasons[$path] ?? '')) === '') {
                $violations[] = sprintf('%s: %s has no reason in the baseline reasons map', $pattern, $path);
            }
        }
    }

    expect($violations)->toBe([]);

    foreach ($baseline['totals'] as $pattern => $total) {
        expect($total)->toBe(array_sum($baseline['patterns'][$pattern] ?? []));
    }

    expect($baseline['generated_by'])->toBe('php scripts/design-token-guard.php --write-baseline');
});

it('flags every hardcoded colour form the guard must catch', function (string $content, string $pattern) {
    $counts = designTokenGuardScanViewContent($content, designTokenGuardMapped());

    expect($counts[$pattern])->toBe(1, "Expected {$pattern} to count exactly once for: {$content}");
    expect(array_sum($counts))->toBe(1, "Expected one counted occurrence in total for: {$content}");
})->with([
    'bag arbitrary colour utility' => ['<div class="bg-[#8979FF]"></div>', 'arbitrary-color-utility'],
    'text arbitrary colour utility' => ['<span class="text-[#123456]">x</span>', 'arbitrary-color-utility'],
    'border arbitrary colour utility' => ['<div class="border-[#000]"></div>', 'arbitrary-color-utility'],
    'fill arbitrary colour utility' => ['<svg class="fill-[#fff]"></svg>', 'arbitrary-color-utility'],
    'ring arbitrary colour utility' => ['<input class="ring-[rgb(1,2,3)]">', 'arbitrary-color-utility'],
    'shadow arbitrary colour utility' => ['<div class="shadow-[0_1px_2px_rgba(0,0,0,0.1)]"></div>', 'arbitrary-color-utility'],
    'variant arbitrary colour utility' => ['<div class="dark:hover:!bg-[#123456]"></div>', 'arbitrary-color-utility'],
    'static inline style hex' => ['<div style="color: #abc">x</div>', 'inline-style-color'],
    'bound inline style rgb' => ['<div :style="{ color: \'rgb(1, 2, 3)\' }">x</div>', 'inline-style-color'],
    'php string hex literal' => ['<?php $colour = \'#ff0000\'; ?>', 'view-color-literal'],
    'style block hex literal' => ['<style>.swatch { color: #ffffff; }</style>', 'view-color-literal'],
    'chart script rgba literal' => ['<script>stop(\'rgba(0, 0, 0, 0.5)\');</script>', 'view-color-literal'],
    'unmapped palette family' => ['<div class="dark:bg-emerald-500"></div>', 'unmapped-palette-utility'],
    'unmapped palette shade on text' => ['<span class="text-amber-900">x</span>', 'unmapped-palette-utility'],
]);

it('does not flag token references, mapped palette families, var() channels or comments', function (string $content) {
    $counts = designTokenGuardScanViewContent($content, designTokenGuardMapped());

    expect(array_sum($counts))->toBe(0, "Expected no counted occurrence for: {$content}");
})->with([
    'token arbitrary utility' => ['<body class="bg-[var(--sijilna-surface-canvas)] border-[var(--sijilna-border-subtle)]"></body>'],
    'inline token channels' => ['<div style="background: rgb(var(--sijilna-neutral-800-rgb))">x</div>'],
    'blade style directive tokens' => ['@style([\'background: rgb(var(--sijilna-\'.$scale.\'-rgb))\'])'],
    'mapped palette utilities' => ['<div class="bg-gray-300 text-blue-600 text-pink-500 bg-green-200 border-slate-400 text-rose-600 bg-orange-100 text-yellow-900 text-purple-200 text-violet-50 text-lime-200 bg-cyan-100 text-sky-600 bg-neutral-100"></div>'],
    'blade comment' => ['{{-- bg-[#fff] and #123456 and text-emerald-500 --}}'],
    'html comment' => ['<!-- #ffffff rgba(0,0,0,.5) -->'],
    'css comment' => ['/* #ffffff border: #000; */'],
]);

it('flags arbitrary utilities and colour literals in stylesheets, and allows token channels', function (string $content, string $pattern) {
    $counts = designTokenGuardScanStylesheetContent($content, designTokenGuardMapped());

    expect($counts[$pattern])->toBe(1);
    expect(array_sum($counts))->toBe(1);
})->with([
    'hex literal' => ['.x { color: #fff; }', 'stylesheet-color-literal'],
    'four digit hex literal' => ['.x { color: #ffff; }', 'stylesheet-color-literal'],
    'rgb literal' => ['.x { background: rgba(0, 68, 242, 0.2); }', 'stylesheet-color-literal'],
    'hex literal in a value list' => ['.x { border: 1px solid #d1d5db; }', 'stylesheet-color-literal'],
    'arbitrary utility in @apply' => ['.x { @apply bg-[#eff6ff61]; }', 'arbitrary-color-utility'],
    'unmapped palette in @apply' => ['.x { @apply text-emerald-500; }', 'unmapped-palette-utility'],
]);

it('does not flag token channels or mapped utilities in stylesheets', function (string $content) {
    $counts = designTokenGuardScanStylesheetContent($content, designTokenGuardMapped());

    expect(array_sum($counts))->toBe(0);
})->with([
    'channel rgb' => ['.x { color: rgb(var(--sijilna-neutral-900-rgb)); }'],
    'token var' => ['.x { background: var(--sijilna-surface-card); }'],
    'mapped @apply' => ['.x { @apply bg-gray-100 text-red-600 dark:bg-gray-900; }'],
    'token arbitrary utility' => ['.x { @apply bg-[var(--sijilna-surface-canvas)]; }'],
    'comment literal' => ['/* color: #fff; */ .x { color: inherit; }'],
]);
