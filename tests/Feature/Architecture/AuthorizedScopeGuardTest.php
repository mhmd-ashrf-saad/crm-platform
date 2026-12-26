<?php

function authorizedScopeFiles(): array
{
    $files = [];

    foreach (['app', 'packages'] as $root) {
        $directory = base_path($root);

        if (! is_dir($directory)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = ltrim(substr(
                str_replace('\\', '/', $file->getPathname()),
                strlen(str_replace('\\', '/', base_path()))
            ), '/');

            if ($root === 'packages' && ! str_contains('/'.$relative, '/src/')) {
                continue;
            }

            $files[] = $relative;
        }
    }

    sort($files);

    return array_values(array_unique($files));
}

function authorizedScopeIsTrivia($token): bool
{
    return is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
}

function authorizedScopeNext(array $tokens, int $index): ?int
{
    $count = count($tokens);

    for ($i = $index + 1; $i < $count; $i++) {
        if (authorizedScopeIsTrivia($tokens[$i])) {
            continue;
        }

        return $i;
    }

    return null;
}

function authorizedScopePrevious(array $tokens, int $index): ?int
{
    for ($i = $index - 1; $i >= 0; $i--) {
        if (authorizedScopeIsTrivia($tokens[$i])) {
            continue;
        }

        return $i;
    }

    return null;
}

function authorizedScopeCallName($token): ?string
{
    if (! is_array($token) || ! in_array($token[0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
        return null;
    }

    $name = basename(str_replace('\\', '/', $token[1]));

    return in_array($name, ['getAuthorizedUserIds', 'authorizedUserIds'], true) ? $name : null;
}

function authorizedScopeCallIndexes(array $tokens): array
{
    $calls = [];

    foreach ($tokens as $index => $token) {
        $name = authorizedScopeCallName($token);

        if ($name === null) {
            continue;
        }

        $open = authorizedScopeNext($tokens, $index);

        if ($open === null || $tokens[$open] !== '(') {
            continue;
        }

        $before = authorizedScopePrevious($tokens, $index);

        if ($before !== null && $tokens[$before] === '&') {
            $before = authorizedScopePrevious($tokens, $before);
        }

        if ($before !== null && is_array($tokens[$before]) && $tokens[$before][0] === T_FUNCTION) {
            continue;
        }

        $calls[] = ['index' => $index, 'name' => $name];
    }

    return $calls;
}

function authorizedScopeCallClose(array $tokens, int $callIndex): ?int
{
    $open = authorizedScopeNext($tokens, $callIndex);

    if ($open === null || $tokens[$open] !== '(') {
        return null;
    }

    $depth = 0;

    for ($i = $open, $count = count($tokens); $i < $count; $i++) {
        if ($tokens[$i] === '(') {
            $depth++;
        } elseif ($tokens[$i] === ')') {
            $depth--;

            if ($depth === 0) {
                return $i;
            }
        }
    }

    return null;
}

function authorizedScopeComparesToNull(array $tokens, int $callIndex): bool
{
    $index = authorizedScopeCallClose($tokens, $callIndex);

    if ($index === null) {
        return false;
    }

    while (($next = authorizedScopeNext($tokens, $index)) !== null && $tokens[$next] === ')') {
        $index = $next;
    }

    $operator = authorizedScopeNext($tokens, $index);

    if ($operator === null || ! is_array($tokens[$operator])) {
        return false;
    }

    if (! in_array($tokens[$operator][0], [T_IS_IDENTICAL, T_IS_NOT_IDENTICAL], true)) {
        return false;
    }

    $literal = authorizedScopeNext($tokens, $operator);

    return $literal !== null
        && is_array($tokens[$literal])
        && $tokens[$literal][0] === T_STRING
        && strtolower($tokens[$literal][1]) === 'null';
}

function authorizedScopeAllowedCallers(): array
{
    return [
        'getAuthorizedUserIds' => [
            'packages/Webkul/Admin/src/Bouncer.php',
            'packages/Webkul/Admin/src/Policies/RecordAccessPolicy.php',
        ],
        'authorizedUserIds' => [
            'packages/Webkul/Admin/src/Policies/RecordAccessPolicy.php',
        ],
    ];
}

function authorizedScopeNullExemptPaths(): array
{
    return [
        'packages/Webkul/Admin/src/Bouncer.php',
        'packages/Webkul/Admin/src/Policies/RecordAccessPolicy.php',
    ];
}

function authorizedScopeViolations(array $sources): array
{
    $allowedCallers = authorizedScopeAllowedCallers();
    $nullExemptPaths = authorizedScopeNullExemptPaths();

    $directCalls = [];
    $nullComparisons = [];

    foreach ($sources as $path => $source) {
        $tokens = token_get_all($source);

        foreach (authorizedScopeCallIndexes($tokens) as ['index' => $index, 'name' => $name]) {
            $line = is_array($tokens[$index]) ? $tokens[$index][2] : 0;

            if (! in_array($path, $allowedCallers[$name], true)) {
                $directCalls[] = "{$path}:{$line}";
            }

            if (! in_array($path, $nullExemptPaths, true) && authorizedScopeComparesToNull($tokens, $index)) {
                $nullComparisons[] = "{$path}:{$line}";
            }
        }
    }

    return [
        'directCalls' => $directCalls,
        'nullComparisons' => $nullComparisons,
    ];
}

it('keeps every authorized scope lookup behind Bouncer::constrain', function () {
    $files = authorizedScopeFiles();

    $allowedCallers = [
        'packages/Webkul/Admin/src/Bouncer.php',
        'packages/Webkul/Admin/src/Policies/RecordAccessPolicy.php',
    ];

    $sources = [];

    foreach ($files as $path) {
        $sources[$path] = (string) file_get_contents(base_path($path));
    }

    $violations = authorizedScopeViolations($sources);

    expect($files)->not->toBeEmpty()
        ->and($files)->toContain(...$allowedCallers)
        ->and($violations['directCalls'])->toBe([])
        ->and($violations['nullComparisons'])->toBe([]);
});

it('flags an inline RecordAccessPolicy authorizedUserIds lookup', function () {
    $violations = authorizedScopeViolations([
        'app/Http/Fixture.php' => <<<'PHP'
            <?php

            $userIds = app(\Webkul\Admin\Policies\RecordAccessPolicy::class)->authorizedUserIds($user);

            if ($userIds !== null) {
                $query->whereIn('leads.user_id', $userIds);
            }
            PHP,
    ]);

    expect($violations['directCalls'])->toBe(['app/Http/Fixture.php:3'])
        ->and($violations['nullComparisons'])->toBe([]);
});

it('allows the helper and policy to call their own scope accessors', function () {
    $violations = authorizedScopeViolations([
        'packages/Webkul/Admin/src/Bouncer.php' => '<?php $this->getAuthorizedUserIds($user);',
        'packages/Webkul/Admin/src/Policies/RecordAccessPolicy.php' => '<?php $this->authorizedUserIds($user); $this->bouncer->getAuthorizedUserIds($user);',
    ]);

    expect($violations['directCalls'])->toBe([])
        ->and($violations['nullComparisons'])->toBe([]);
});
