<?php

function rtlStripComments(string $css): string
{
    return preg_replace('#/\*.*?\*/#s', '', $css);
}

/** Split a stylesheet into flat selector/body pairs, recursing into @media and @supports. */
function rtlRules(string $css): array
{
    $rules = [];
    rtlCollectRules(rtlStripComments($css), $rules);

    return $rules;
}

function rtlCollectRules(string $css, array &$rules): void
{
    $length = strlen($css);
    $cursor = 0;

    while ($cursor < $length) {
        $open = strpos($css, '{', $cursor);

        if ($open === false) {
            break;
        }

        $depth = 1;
        $end = $open + 1;

        while ($end < $length && $depth > 0) {
            if ($css[$end] === '{') {
                $depth++;
            } elseif ($css[$end] === '}') {
                $depth--;
            }
            $end++;
        }

        $prelude = trim(substr($css, $cursor, $open - $cursor));
        $body = trim(substr($css, $open + 1, $end - $open - 2));
        $cursor = $end;

        if (str_starts_with($prelude, '@media') || str_starts_with($prelude, '@supports')) {
            rtlCollectRules($body, $rules);

            continue;
        }

        if (str_starts_with($prelude, '@')) {
            continue;
        }

        foreach (array_map('trim', explode(',', $prelude)) as $selector) {
            if ($selector !== '') {
                $rules[] = ['selector' => $selector, 'body' => $body];
            }
        }
    }
}

/** The physical direction utility families forbidden in views. */
function rtlPhysicalPattern(): string
{
    return '/^(?:'
        .'!?-?(?:ml|mr|pl|pr)-(?:\[[^\]]+\]|[0-9]+(?:\.[0-9]+)?|px|auto)'
        .'|text-(?:left|right)'
        .'|!?-?(?:left|right)-(?:\[[^\]]+\]|[0-9]+(?:\.[0-9]+)?(?:\/[0-9]+)?|auto|full|px)'
        .'|!?border-[lr](?:$|-(?:[0-9]+|\[[^\]]+\]|[A-Za-z0-9_-]+))'
        .'|!?rounded-[lr](?:$|-(?:\[[^\]]+\]|[A-Za-z0-9]+))'
        .'|float-(?:left|right)'
        .'|space-x-(?:[0-9]+(?:\.[0-9]+)?|\[[^\]]+\]|reverse)'
        .'|-?translate-x-(?:\[[^\]]+\]|[0-9]+(?:\.[0-9]+)?(?:\/[0-9]+)?|full|px)'
        .'|bg-gradient-to-(?:r|l)'
        .')$/';
}

function rtlLogicalPattern(): string
{
    return '/^(?:'
        .'!?(?:ps|pe|ms|me)-(?:\[[^\]]+\]|[0-9]+(?:\.[0-9]+)?|px|auto)'
        .'|!?(?:start|end)-(?:\[[^\]]+\]|[0-9]+(?:\.[0-9]+)?(?:\/[0-9]+)?|auto|full|px)'
        .'|text-(?:start|end)'
        .'|!?border-[se](?:$|-(?:[0-9]+|\[[^\]]+\]|[A-Za-z0-9_-]+))'
        .'|!?rounded-[se](?:$|-(?:\[[^\]]+\]|[A-Za-z0-9]+))'
        .'|float-(?:start|end)'
        .')$/';
}

/** Split a class string on whitespace without breaking arbitrary values. */
function rtlSplitTokens(string $value): array
{
    $tokens = [];
    $current = '';
    $bracket = 0;
    $paren = 0;
    $length = strlen($value);

    for ($i = 0; $i < $length; $i++) {
        $char = $value[$i];

        if ($char === '[') {
            $bracket++;
        } elseif ($char === ']') {
            $bracket--;
        } elseif ($char === '(') {
            $paren++;
        } elseif ($char === ')') {
            $paren--;
        }

        if (ctype_space($char) && $bracket <= 0 && $paren <= 0) {
            if ($current !== '') {
                $tokens[] = $current;
                $current = '';
            }

            continue;
        }

        $current .= $char;
    }

    if ($current !== '') {
        $tokens[] = $current;
    }

    return $tokens;
}

/** Strip Tailwind variant prefixes (respecting brackets) and return the base utility. */
function rtlBaseUtility(string $token): string
{
    $parts = [];
    $current = '';
    $bracket = 0;
    $paren = 0;
    $length = strlen($token);

    for ($i = 0; $i < $length; $i++) {
        $char = $token[$i];

        if ($char === '[') {
            $bracket++;
        } elseif ($char === ']') {
            $bracket--;
        } elseif ($char === '(') {
            $paren++;
        } elseif ($char === ')') {
            $paren--;
        }

        if ($char === ':' && $bracket <= 0 && $paren <= 0) {
            $parts[] = $current;
            $current = '';

            continue;
        }

        $current .= $char;
    }

    $parts[] = $current;

    return end($parts);
}

function rtlCandidateStrings(string $content, string $filename): array
{
    $found = [];

    if (str_ends_with($filename, '.blade.php')) {
        // Static and bound class attributes, both quote styles.
        preg_match_all(
            '/(?<![\w:$:-])(:?)class\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/s',
            $content,
            $attributes,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE
        );

        foreach ($attributes as $attribute) {
            $bound = ($attribute[1][0] ?? '') === ':';
            $value = ($attribute[2][0] ?? '').($attribute[3][0] ?? '');
            $offset = $attribute[0][1];

            if ($bound) {
                preg_match_all('/\'([^\']*)\'|"([^"]*)"|`([^`]*)`/s', $value, $literals, PREG_SET_ORDER);

                foreach ($literals as $literal) {
                    $found[] = [$offset, ($literal[1] ?? '').($literal[2] ?? '').($literal[3] ?? '')];
                }
            } else {
                $found[] = [$offset, $value];
            }
        }

        // Component attribute bags: $attributes->merge(['class' => '...']).
        preg_match_all(
            "/->merge\(\s*\[[^\]]*?['\"]class['\"]\s*=>\s*(?:\"([^\"]*)\"|'([^']*)')/s",
            $content,
            $merges,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE
        );

        foreach ($merges as $merge) {
            $found[] = [$merge[0][1], ($merge[1][0] ?? '').($merge[2][0] ?? '')];
        }

        // Blade @class([...]) arrays.
        preg_match_all('/@class\(\s*\[(.*?)\]\)/s', $content, $bladeClasses, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($bladeClasses as $bladeClass) {
            preg_match_all('/\'([^\']*)\'|"([^"]*)"/', $bladeClass[1][0], $literals, PREG_SET_ORDER);

            foreach ($literals as $literal) {
                $found[] = [$bladeClass[0][1], ($literal[1] ?? '').($literal[2] ?? '')];
            }
        }

        // Script blocks carry runtime class strings (e.g. transition endpoints).
        preg_match_all('/<script\b[^>]*>(.*?)<\/script>/s', $content, $scripts, PREG_OFFSET_CAPTURE);

        foreach ($scripts[1] as [$body, $bodyOffset]) {
            preg_match_all(
                '/\'((?:\\\\.|[^\'\\\\])*)\'|"((?:\\\\.|[^"\\\\])*)"|`((?:\\\\.|[^`\\\\])*)`/s',
                $body,
                $literals,
                PREG_SET_ORDER | PREG_OFFSET_CAPTURE
            );

            foreach ($literals as $literal) {
                $found[] = [$bodyOffset + $literal[0][1], ($literal[1][0] ?? '').($literal[2][0] ?? '').($literal[3][0] ?? '')];
            }
        }
    } else {
        preg_match_all(
            '/\'((?:\\\\.|[^\'\\\\])*)\'|"((?:\\\\.|[^"\\\\])*)"|`((?:\\\\.|[^`\\\\])*)`/s',
            $content,
            $literals,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE
        );

        foreach ($literals as $literal) {
            $found[] = [$literal[0][1], ($literal[1][0] ?? '').($literal[2][0] ?? '').($literal[3][0] ?? '')];
        }
    }

    return $found;
}

function rtlScanViews(): array
{
    $roots = [
        'packages/Webkul/Admin/src/Resources/views',
        'packages/Webkul/Installer/src/Resources/views',
        'packages/Webkul/WebForm/src/Resources/views',
        'packages/Sijilna/Brand/resources/views',
        'packages/Sijilna/Ui/resources/views',
        'packages/Sijilna/Ui/resources/js',
    ];

    $physicalPattern = rtlPhysicalPattern();
    $logicalPattern = rtlLogicalPattern();
    $filesScanned = 0;
    $logical = 0;
    $physical = [];

    foreach ($roots as $directory) {
        $root = realpath(base_path($directory));

        expect($root)->not->toBeFalse();

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($files as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $filename = $file->getFilename();
            $isBlade = str_ends_with($filename, '.blade.php');
            $isVue = str_ends_with($filename, '.vue');
            $isJs = str_ends_with($filename, '.js');

            if (! $isBlade && ! $isVue && ! $isJs) {
                continue;
            }

            $filesScanned++;
            $path = $file->getPathname();
            $relative = ltrim(str_replace(base_path().'/', '', $path), '/');
            $content = file_get_contents($path);

            foreach (rtlCandidateStrings($content, $filename) as [$offset, $value]) {
                $tokens = rtlSplitTokens($value);

                if ($tokens === []) {
                    continue;
                }

                $bases = [];

                foreach ($tokens as $token) {
                    $bases[] = rtlBaseUtility($token);
                }

                $line = substr_count(substr($content, 0, $offset), "\n") + 1;

                foreach ($tokens as $index => $token) {
                    $base = $bases[$index];

                    if (preg_match($logicalPattern, $base)) {
                        $logical++;
                    }

                    if (preg_match($physicalPattern, $base)) {
                        $physical[] = [
                            'file' => $relative,
                            'line' => $line,
                            'token' => $token,
                            'base' => $base,
                            'class_tokens' => array_values(array_unique($bases)),
                        ];
                    }
                }
            }
        }
    }

    return ['files' => $filesScanned, 'physical' => $physical, 'logical' => $logical];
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

it('forbids physical direction utilities in the views and JS templates', function () {
    $allowed = [
        // Centring: pairs with -translate-x-1/2, which has no logical form.
        'left-1/2' => 'centres the element with -translate-x-1/2',
        '-translate-x-1/2' => 'centres an element paired with left-1/2',
        // Transforms are physical; direction-aware slide endpoints use ltr:/rtl: pairs.
        'translate-x-0' => 'transition endpoint',
        'translate-x-full' => 'slide endpoint',
        '-translate-x-full' => 'slide endpoint in the ltr:/rtl: pair',
    ];

    $allowedByFile = [
        'packages/Webkul/Admin/src/Resources/views/components/drawer/index.blade.php' => [
            'right-0' => 'position=right panel stays pinned to the physical right edge in both directions',
        ],
    ];

    // Both-edge pins mirror to the same box; inset-x-* is preferred but these stay allowed.
    $identityPairs = [
        ['left-0', 'right-0'],
        ['left-[6px]', 'right-[6px]'],
    ];

    $scan = rtlScanViews();

    expect($scan['files'])->toBeGreaterThan(300);
    expect($scan['logical'])->toBeGreaterThan(80);

    $violations = [];

    foreach ($scan['physical'] as $occurrence) {
        $base = $occurrence['base'];

        if (isset($allowed[$base])) {
            continue;
        }

        if (isset($allowedByFile[$occurrence['file']][$base])) {
            continue;
        }

        $identity = false;

        foreach ($identityPairs as $pair) {
            if (in_array($pair[0], $occurrence['class_tokens'], true) && in_array($pair[1], $occurrence['class_tokens'], true)) {
                $identity = true;
                break;
            }
        }

        if ($identity) {
            continue;
        }

        $violations[] = $occurrence['file'].':'.$occurrence['line'].' '.$occurrence['token'];
    }

    $violations = array_values(array_unique($violations));

    expect($violations)->toBe([], 'Physical direction utilities found in views: '.implode(', ', $violations));
});

it('removes the hand-written RTL mirror block from the token source and generated stylesheet', function () {
    foreach ([
        'packages/Sijilna/Brand/tokens/components.css',
        'packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css',
    ] as $file) {
        $css = file_get_contents(base_path($file));

        expect($css)->not->toContain('RTL MIRROR');
        expect(preg_match('/html\[dir=["\']?rtl["\']?\]\s*\[class~=/', $css))->toBe(0, $file.' still carries a class-token mirror rule');
        expect(substr_count($css, 'html[dir="rtl"]'))->toBe(0, $file.' still scopes rules to html[dir="rtl"]');
    }
});

it('serves app.css direction rules and logical utilities from the built stylesheets without a mirror rule', function () {
    $manifest = json_decode(file_get_contents(base_path('public/admin/build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
    $entry = $manifest['src/Resources/assets/css/app.css'] ?? null;

    expect($entry)->not->toBeNull();

    $css = file_get_contents(base_path('public/admin/build/'.$entry['file']));
    $rules = rtlRules($css);

    $find = fn (string $selector) => array_values(
        array_filter($rules, fn ($rule) => $rule['selector'] === $selector)
    );

    $darkStage = $find('.dark[dir=rtl] .stage:before');

    expect($darkStage)->toHaveCount(1);
    expect($darkStage[0]['body'])->toContain('border-inline-start-color:#030712');

    expect($find('.dark [dir=rtl] .stage:before'))->toBe([]);

    $select = $find('[dir=rtl] .custom-select');

    expect($select)->toHaveCount(1);
    expect($select[0]['body'])->toContain('background-position-x:10px');

    foreach (['ps-2\\.5', 'pe-10', 'ms-4', 'me-1', 'start-0', 'end-2', 'text-start', 'text-end', 'rounded-s-md', 'rounded-e-md', 'border-s', 'float-end'] as $utility) {
        expect(str_contains($css, '.'.$utility))->toBeTrue('Built admin stylesheet is missing the logical utility '.$utility);
    }

    $built = [];

    foreach ([
        'public/admin/build',
        'public/webform/build',
        'public/installer/build',
        'public/sijilna-ui/build',
    ] as $directory) {
        $root = base_path($directory);

        if (! is_dir($root)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.css')) {
                $built[] = $file->getPathname();
            }
        }
    }

    expect($built)->not->toBeEmpty();

    foreach ($built as $path) {
        $contents = rtlStripComments(file_get_contents($path));

        expect(preg_match('/html\[dir=["\']?rtl["\']?\]\s*\[class~/', $contents))->toBe(0, $path.' still carries an RTL class-token mirror rule');
    }
});
