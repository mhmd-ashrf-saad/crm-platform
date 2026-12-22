<?php

/*
 * The design-token guard scanner (bead crm-7qu.18).
 *
 * One pure-PHP scanner, loaded by tests/Feature/DesignTokenGuardTest.php and by
 * scripts/design-token-guard.php, so the baseline writer and the assertion can never drift.
 * No Laravel bootstrap, no database, no browser: three view roots and the committed stylesheets.
 */

const DESIGN_TOKEN_GUARD_PALETTE_FAMILIES = [
    'amber', 'blue', 'cyan', 'emerald', 'fuchsia', 'gray', 'green', 'indigo',
    'lime', 'neutral', 'orange', 'pink', 'purple', 'red', 'rose', 'sky',
    'slate', 'stone', 'teal', 'violet', 'yellow', 'zinc',
];

const DESIGN_TOKEN_GUARD_VIEW_ROOTS = [
    'packages/Webkul/Admin/src/Resources/views',
    'packages/Sijilna/Brand/resources/views',
    'packages/Webkul/WebForm/src/Resources/views',
    'packages/Sijilna/Ui/resources/views',
    'packages/Sijilna/Ui/resources/js',
];

const DESIGN_TOKEN_GUARD_STYLESHEET = 'packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css';

const DESIGN_TOKEN_GUARD_GENERATED_STYLESHEETS = [
    'packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css',
    'packages/Sijilna/Ui/resources/assets/css/twenty-tokens.css',
];

const DESIGN_TOKEN_GUARD_TAILWIND_CONFIG = 'packages/Webkul/Admin/tailwind.config.js';

const DESIGN_TOKEN_GUARD_PATTERNS = [
    'arbitrary-color-utility',
    'unmapped-palette-utility',
    'inline-style-color',
    'view-color-literal',
    'stylesheet-color-literal',
];

/** Strip blade, HTML and CSS/JS comments so documentation prose is never counted as a colour. */
function designTokenGuardStripComments(string $content): string
{
    $content = preg_replace('~\{\{--.*?--\}\}~s', '', $content) ?? $content;
    $content = preg_replace('~<!--.*?-->~s', '', $content) ?? $content;

    return preg_replace('~/\*.*?\*/~s', '', $content) ?? $content;
}

/**
 * Palette families the admin Tailwind config maps onto tokens, read from the config itself so
 * mapping a new family there is enough to let its utilities through.
 *
 * @return list<string>
 */
function designTokenGuardMappedFamilies(string $configPath): array
{
    $config = file_get_contents($configPath);

    if ($config === false) {
        throw new RuntimeException("Cannot read Tailwind config: {$configPath}");
    }

    $config = preg_replace('~/\*.*?\*/~s', '', $config) ?? $config;
    $position = strpos($config, 'colors:');

    if ($position === false) {
        throw new RuntimeException("No colors block in Tailwind config: {$configPath}");
    }

    $open = strpos($config, '{', $position);

    if ($open === false) {
        throw new RuntimeException("No colors block in Tailwind config: {$configPath}");
    }

    $depth = 0;
    $end = null;

    for ($i = $open, $length = strlen($config); $i < $length; $i++) {
        if ($config[$i] === '{') {
            $depth++;
        } elseif ($config[$i] === '}') {
            $depth--;

            if ($depth === 0) {
                $end = $i;
                break;
            }
        }
    }

    if ($end === null) {
        throw new RuntimeException("Unclosed colors block in Tailwind config: {$configPath}");
    }

    $block = substr($config, $open + 1, $end - $open - 1);
    preg_match_all('/([A-Za-z][A-Za-z0-9_-]*)\s*:\s*\{/', $block, $matches);

    $families = array_values(array_unique($matches[1]));
    sort($families);

    return $families;
}

/** @return list<string> Stock Tailwind palette families the config leaves unmapped. */
function designTokenGuardUnmappedFamilies(array $mappedFamilies): array
{
    $unmapped = array_values(array_diff(DESIGN_TOKEN_GUARD_PALETTE_FAMILIES, $mappedFamilies));
    sort($unmapped);

    return $unmapped;
}

function designTokenGuardLiteralRegex(bool $allowFourDigitHex = false): string
{
    $hex = $allowFourDigitHex ? '[0-9a-fA-F]{3,8}' : '(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3})';

    return '/(?<![\w&])#'.$hex.'\b|(?<![A-Za-z])(?:rgba?|hsla?|oklch|oklab)\(\s*[0-9.]/';
}

function designTokenGuardCountLiterals(string $value, bool $allowFourDigitHex = false): int
{
    $value = preg_replace('/var\(\s*--[A-Za-z0-9-]+\s*\)/', '', $value) ?? $value;

    return (int) preg_match_all(designTokenGuardLiteralRegex($allowFourDigitHex), $value);
}

function designTokenGuardArbitraryUtilityRegex(): string
{
    return '/(?:[a-z0-9-]+:)*!?(?:bg|text|border|fill|ring|from|to|via|divide|placeholder|stroke|shadow|outline|decoration|caret|accent)-\[([^\]\s"\']+)\]/i';
}

function designTokenGuardUtilityHasColourLiteral(string $inner): bool
{
    $inner = preg_replace('/var\(\s*--[A-Za-z0-9-]+\s*\)/', '', $inner) ?? $inner;

    return (bool) preg_match('/#[0-9a-fA-F]{3,8}\b|(?:rgba?|hsla?|oklch|oklab|color)\(/i', $inner);
}

function designTokenGuardUnmappedPaletteRegex(array $mappedFamilies): string
{
    $unmapped = designTokenGuardUnmappedFamilies($mappedFamilies);

    if ($unmapped === []) {
        return '/(?!)/';
    }

    $alternation = implode('|', array_map(fn (string $family): string => preg_quote($family, '/'), $unmapped));

    return '/(?<![A-Za-z0-9_-])(?:[a-z0-9-]+:)*!?(?:bg|text|border|ring|from|to|via|divide|placeholder|fill|stroke|shadow|outline|decoration|caret|accent)-(?:'.$alternation.')-[0-9]{2,3}(?:\/[0-9]{1,3})?\b/';
}

/**
 * Patterns are counted in a fixed order so no literal is counted twice: an inline style attribute
 * claims its value, then an arbitrary colour utility claims its class token, then the remaining
 * literals fall to the file-level pattern.
 *
 * @return array<string, int>
 */
function designTokenGuardScanViewContent(string $content, array $mappedFamilies): array
{
    $counts = array_fill_keys(DESIGN_TOKEN_GUARD_PATTERNS, 0);
    $content = designTokenGuardStripComments($content);

    $inline = 0;
    $content = preg_replace_callback(
        '/(?<![A-Za-z0-9_-])(?::?style)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i',
        function (array $match) use (&$inline): string {
            $value = ($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? '');
            $inline += designTokenGuardCountLiterals($value);

            return ' ';
        },
        $content
    ) ?? $content;

    $counts['inline-style-color'] = $inline;

    $arbitrary = 0;
    $content = preg_replace_callback(
        designTokenGuardArbitraryUtilityRegex(),
        function (array $match) use (&$arbitrary): string {
            if (designTokenGuardUtilityHasColourLiteral($match[1])) {
                $arbitrary++;

                return ' ';
            }

            return $match[0];
        },
        $content
    ) ?? $content;

    $counts['arbitrary-color-utility'] = $arbitrary;
    $counts['unmapped-palette-utility'] = (int) preg_match_all(
        designTokenGuardUnmappedPaletteRegex($mappedFamilies),
        $content
    );
    $counts['view-color-literal'] = designTokenGuardCountLiterals($content);

    return $counts;
}

/** @return array<string, int> */
function designTokenGuardScanStylesheetContent(string $content, array $mappedFamilies): array
{
    $counts = array_fill_keys(DESIGN_TOKEN_GUARD_PATTERNS, 0);
    $content = designTokenGuardStripComments($content);

    $arbitrary = 0;
    $content = preg_replace_callback(
        designTokenGuardArbitraryUtilityRegex(),
        function (array $match) use (&$arbitrary): string {
            if (designTokenGuardUtilityHasColourLiteral($match[1])) {
                $arbitrary++;

                return ' ';
            }

            return $match[0];
        },
        $content
    ) ?? $content;

    $counts['arbitrary-color-utility'] = $arbitrary;
    $counts['unmapped-palette-utility'] = (int) preg_match_all(
        designTokenGuardUnmappedPaletteRegex($mappedFamilies),
        $content
    );
    $counts['stylesheet-color-literal'] = designTokenGuardCountLiterals($content, true);

    return $counts;
}

/** @return list<string> Repo-relative `.blade.php` / `.php` / `.vue` / `.js` files under the view roots. */
function designTokenGuardViewFiles(string $root, array $viewRoots = DESIGN_TOKEN_GUARD_VIEW_ROOTS): array
{
    $root = rtrim($root, '/');
    $files = [];

    foreach ($viewRoots as $directory) {
        $path = $root.'/'.trim($directory, '/');

        if (! is_dir($path)) {
            throw new RuntimeException("Missing view root: {$directory}");
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && preg_match('/\.(?:blade\.php|php|vue|js)$/', $file->getFilename())) {
                $files[] = ltrim(substr($file->getPathname(), strlen($root)), '/');
            }
        }
    }

    sort($files);

    return array_values(array_unique($files));
}

function designTokenGuardStylesheetFiles(string $root): array
{
    $root = rtrim($root, '/');
    $command = 'git -C '.escapeshellarg($root).' ls-files -z -- "*.css"';
    $lines = [];
    $status = 0;
    exec($command, $lines, $status);

    if ($status !== 0) {
        throw new RuntimeException('git ls-files failed; cannot enumerate committed stylesheets.');
    }

    $files = array_filter(explode("\0", implode("\0", $lines)), fn (string $path): bool => $path !== '');

    $files = array_values(array_filter($files, function (string $path): bool {
        if (in_array($path, DESIGN_TOKEN_GUARD_GENERATED_STYLESHEETS, true)) {
            return false;
        }

        return ! preg_match('~^public/.+/build/~', $path);
    }));

    sort($files);

    return $files;
}

/** @return list<string> Generated token sheets that are committed. */
function designTokenGuardGeneratedStylesheets(string $root): array
{
    $root = rtrim($root, '/');
    $bytes = shell_exec('git -C '.escapeshellarg($root).' ls-files -- "*.css"') ?? '';
    $files = array_values(array_filter(explode("\n", $bytes), fn (string $path): bool => $path !== ''));
    $generated = array_values(array_intersect(DESIGN_TOKEN_GUARD_GENERATED_STYLESHEETS, $files));
    sort($generated);

    return $generated;
}

/**
 * @return array{counts: array<string, array<string, int>>, view_files: list<string>, stylesheets: list<string>}
 */
function designTokenGuardScan(string $root, array $mappedFamilies, ?array $stylesheets = null): array
{
    $root = rtrim($root, '/');
    $counts = array_fill_keys(DESIGN_TOKEN_GUARD_PATTERNS, []);
    $viewFiles = designTokenGuardViewFiles($root);
    $stylesheets ??= designTokenGuardStylesheetFiles($root);

    foreach ($viewFiles as $relative) {
        $content = file_get_contents($root.'/'.$relative);

        if ($content === false) {
            throw new RuntimeException("Cannot read view: {$relative}");
        }

        foreach (designTokenGuardScanViewContent($content, $mappedFamilies) as $pattern => $count) {
            if ($count > 0) {
                $counts[$pattern][$relative] = ($counts[$pattern][$relative] ?? 0) + $count;
            }
        }
    }

    foreach ($stylesheets as $relative) {
        $content = file_get_contents($root.'/'.$relative);

        if ($content === false) {
            throw new RuntimeException("Cannot read stylesheet: {$relative}");
        }

        foreach (designTokenGuardScanStylesheetContent($content, $mappedFamilies) as $pattern => $count) {
            if ($count > 0) {
                $counts[$pattern][$relative] = ($counts[$pattern][$relative] ?? 0) + $count;
            }
        }
    }

    foreach ($counts as $pattern => $map) {
        ksort($map);
        $counts[$pattern] = $map;
    }

    return [
        'counts' => $counts,
        'view_files' => $viewFiles,
        'stylesheets' => $stylesheets,
        'generated_stylesheets' => designTokenGuardGeneratedStylesheets($root),
    ];
}
