<?php

/**
 * Guards the Arabic RTL pass (bead crm-7qu.16, crm-7qu.16.2): the stylesheets we own declare
 * directions with logical properties, every mirror rule is scoped to `html[dir="rtl"]`, every
 * bare physical direction utility an admin, brand or web-form view carries resolves to a mirror
 * rule for its exact class combination (or to the recorded skip list), and the built admin
 * stylesheet serves the direction rules app.css declares.
 */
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

function rtlMirrorRules(): array
{
    $css = file_get_contents(base_path('packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css'));
    $start = strpos($css, 'RTL MIRROR (bead crm-7qu.16');

    expect($start)->not->toBeFalse();

    $block = substr($css, strrpos(substr($css, 0, $start), '/*'));
    $rules = rtlRules($block);

    expect($rules)->not->toBeEmpty();

    return $rules;
}

/**
 * The class-token conditions on the subject compound of a mirror selector: the single
 * `[class~="..."]` tokens it requires on the element, and the tokens it excludes through
 * `:not([class~="..."])`. Conditions inside `:has(...)` belong to children and are not subject
 * conditions.
 */
function rtlSelectorConditions(string $selector): array
{
    $prefix = 'html[dir="rtl"] ';
    $conditions = ['scoped' => false, 'required' => [], 'excluded' => []];

    if (! str_starts_with($selector, $prefix)) {
        return $conditions;
    }

    $conditions['scoped'] = true;
    $rest = substr($selector, strlen($prefix));
    $compound = '';
    $paren = 0;
    $bracket = 0;
    $quote = null;
    $length = strlen($rest);

    for ($i = 0; $i < $length; $i++) {
        $char = $rest[$i];

        if ($quote !== null) {
            $compound .= $char;
            if ($char === $quote) {
                $quote = null;
            }

            continue;
        }

        if ($char === '"' || $char === "'") {
            $quote = $char;
            $compound .= $char;

            continue;
        }

        if ($char === '[') {
            $bracket++;
        } elseif ($char === ']') {
            $bracket--;
        } elseif ($char === '(') {
            $paren++;
        } elseif ($char === ')') {
            $paren--;
        } elseif ($paren === 0 && $bracket === 0 && in_array($char, [' ', '>', '+', '~'], true)) {
            break;
        }

        $compound .= $char;
    }

    $withoutHas = preg_replace('/:has\((?:[^()]|\([^()]*\))*\)/', '', $compound);

    preg_match_all('/:not\(\s*\[class~="([^"]+)"\]\s*\)/', $withoutHas, $excluded);
    $conditions['excluded'] = array_values(array_unique($excluded[1]));

    $withoutNot = preg_replace('/:not\(\s*\[class~="([^"]+)"\]\s*\)/', '', $withoutHas);

    preg_match_all('/\[class~="([^"]+)"\]/', $withoutNot, $required);
    $conditions['required'] = array_values(array_unique($required[1]));

    return $conditions;
}

function rtlViewOccurrences(): array
{
    $directories = [
        'packages/Webkul/Admin/src/Resources/views',
        'packages/Sijilna/Brand/resources/views',
        'packages/Webkul/WebForm/src/Resources/views',
    ];

    $candidatesByFile = [];

    foreach ($directories as $directory) {
        $root = realpath(base_path($directory));

        expect($root)->not->toBeFalse();

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($files as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $path = $file->getPathname();
            $relative = ltrim(str_replace(base_path(), '', $path), '/');
            $content = file_get_contents($path);
            $found = [];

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

            foreach ($found as [$offset, $value]) {
                $tokens = [];

                foreach (preg_split('/\s+/', $value) as $token) {
                    if ($token === '' || ! preg_match('/^[A-Za-z0-9_!\[\]\-.\/]+$/', $token)) {
                        continue;
                    }

                    $tokens[$token] = true;
                }

                if ($tokens !== []) {
                    $candidatesByFile[] = [
                        'file' => $relative,
                        'line' => substr_count(substr($content, 0, $offset), "\n") + 1,
                        'tokens' => $tokens,
                    ];
                }
            }
        }
    }

    return $candidatesByFile;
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

it('scopes every mirror rule to html[dir="rtl"] with real declarations', function () {
    $rules = rtlMirrorRules();

    expect(count($rules))->toBeGreaterThan(40);

    foreach ($rules as $rule) {
        $conditions = rtlSelectorConditions($rule['selector']);

        expect($conditions['scoped'])->toBeTrue('Mirror rule is not scoped to html[dir="rtl"]: '.$rule['selector']);
        expect($rule['body'])->not->toBe('', 'Mirror rule has no declarations: '.$rule['selector']);
    }
});

it('resolves every bare physical direction utility in the views to an exact mirror rule', function () {
    $skipped = [
        // Centring and both-edge pins mirror to themselves or lose their meaning if flipped.
        'left-1/2',
        'left-[6px]',
        'right-[6px]',
        'translate-x-0',
    ];

    $identityPairs = [
        ['left-0', 'right-0'],
        ['left-[6px]', 'right-[6px]'],
    ];

    $families = '/^(ml|mr|pl|pr)-|^(text-left|text-right)$|^(left|right)-|^float-(left|right)$|^!?rounded-[lr]($|-)|^border-[lr]($|-)|^space-x-|^translate-x-|^bg-gradient-to-/';

    $rules = array_map(
        fn ($rule) => $rule + rtlSelectorConditions($rule['selector']),
        rtlMirrorRules()
    );

    $bareTokens = [];
    $missing = [];

    foreach (rtlViewOccurrences() as $occurrence) {
        $classTokens = array_keys($occurrence['tokens']);

        foreach ($classTokens as $token) {
            if (! preg_match($families, $token)) {
                continue;
            }

            $bareTokens[$token] = true;

            if (in_array($token, $skipped, true)) {
                continue;
            }

            $isIdentityPair = false;

            foreach ($identityPairs as $pair) {
                if (in_array($token, $pair, true) && array_diff($pair, $classTokens) === []) {
                    $isIdentityPair = true;
                }
            }

            if ($isIdentityPair) {
                continue;
            }

            $covered = false;

            foreach ($rules as $rule) {
                if (! in_array($token, $rule['required'], true)) {
                    continue;
                }

                if (array_diff($rule['required'], $classTokens) !== []) {
                    continue;
                }

                if (array_intersect($rule['excluded'], $classTokens) !== []) {
                    continue;
                }

                $covered = true;
                break;
            }

            if (! $covered) {
                $missing[] = $occurrence['file'].':'.$occurrence['line'].' '.$token;
            }
        }
    }

    expect(count($bareTokens))->toBeGreaterThan(25);

    expect($missing)->toBe([], 'These bare physical utilities have no mirror rule for their class combination: '.implode(', ', $missing));
});

it('serves the RTL direction rules from the built admin stylesheet', function () {
    $manifest = json_decode(file_get_contents(base_path('public/admin/build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
    $entry = $manifest['src/Resources/assets/css/app.css'] ?? null;

    expect($entry)->not->toBeNull();

    $rules = rtlRules(file_get_contents(base_path('public/admin/build/'.$entry['file'])));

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
});
