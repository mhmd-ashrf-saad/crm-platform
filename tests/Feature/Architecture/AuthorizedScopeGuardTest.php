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

function authorizedScopeName($token): ?string
{
    if (! is_array($token) || ! in_array($token[0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
        return null;
    }

    return basename(str_replace('\\', '/', $token[1]));
}

function authorizedScopeCallIndexes(array $tokens): array
{
    $calls = [];

    foreach ($tokens as $index => $token) {
        if (authorizedScopeName($token) !== 'getAuthorizedUserIds') {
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

        $calls[] = $index;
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

it('keeps every authorized scope lookup behind Bouncer::constrain', function () {
    $files = authorizedScopeFiles();

    $allowedCallers = [
        'packages/Webkul/Admin/src/Bouncer.php',
        'packages/Webkul/Admin/src/Policies/RecordAccessPolicy.php',
    ];

    $directCalls = [];
    $nullComparisons = [];

    foreach ($files as $path) {
        $tokens = token_get_all((string) file_get_contents(base_path($path)));

        foreach (authorizedScopeCallIndexes($tokens) as $index) {
            $line = is_array($tokens[$index]) ? $tokens[$index][2] : 0;

            if (! in_array($path, $allowedCallers, true)) {
                $directCalls[] = "{$path}:{$line}";
            }

            if ($path !== 'packages/Webkul/Admin/src/Bouncer.php' && authorizedScopeComparesToNull($tokens, $index)) {
                $nullComparisons[] = "{$path}:{$line}";
            }
        }
    }

    expect($files)->not->toBeEmpty()
        ->and($files)->toContain(...$allowedCallers)
        ->and($directCalls)->toBe([])
        ->and($nullComparisons)->toBe([]);
});
