<?php

use Symfony\Component\Process\Process;

function php83IsIgnorable($token): bool
{
    return is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
}

function php83NextSignificant(array $tokens, int $index): int
{
    $count = count($tokens);

    for ($i = $index + 1; $i < $count; $i++) {
        if (php83IsIgnorable($tokens[$i])) {
            continue;
        }

        return $i;
    }

    return $count;
}

function php83SkipBalanced(array $tokens, int $open, string $left, string $right): int
{
    $depth = 0;
    $count = count($tokens);

    for ($i = $open; $i < $count; $i++) {
        if ($tokens[$i] === $left) {
            $depth++;
        } elseif ($tokens[$i] === $right) {
            $depth--;

            if ($depth === 0) {
                return $i;
            }
        }
    }

    return $count - 1;
}

function php83NewClassNameEnd(array $tokens, int $cursor): ?int
{
    $count = count($tokens);

    if ($cursor < $count && $tokens[$cursor] === '(') {
        return php83SkipBalanced($tokens, $cursor, '(', ')');
    }

    $names = [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE, T_NS_SEPARATOR, T_STATIC, T_VARIABLE];
    $end = null;

    while ($cursor < $count) {
        $candidate = $tokens[$cursor];

        if ($candidate === '$') {
            $end = $cursor;
            $cursor = php83NextSignificant($tokens, $cursor);

            if ($cursor < $count && $tokens[$cursor] === '{') {
                $end = php83SkipBalanced($tokens, $cursor, '{', '}');
                $cursor = php83NextSignificant($tokens, $end);
            }

            continue;
        }

        if (! is_array($candidate) || ! in_array($candidate[0], $names, true)) {
            break;
        }

        $end = $cursor;
        $cursor = php83NextSignificant($tokens, $cursor);
    }

    // `::` before the constructor parentheses names a static property; after them it dereferences the new object.
    while ($end !== null && $cursor < $count && is_array($tokens[$cursor]) && $tokens[$cursor][0] === T_DOUBLE_COLON) {
        $member = php83NextSignificant($tokens, $cursor);

        if ($member >= $count) {
            break;
        }

        if ($tokens[$member] === '{') {
            $end = php83SkipBalanced($tokens, $member, '{', '}');
        } elseif (is_array($tokens[$member]) && in_array($tokens[$member][0], [T_STRING, T_VARIABLE, T_CLASS], true)) {
            $end = $member;
        } else {
            break;
        }

        $cursor = php83NextSignificant($tokens, $end);
    }

    return $end;
}

function php83NewExpressionEnd(array $tokens, int $cursor): ?int
{
    $count = count($tokens);

    if ($cursor >= $count) {
        return null;
    }

    if (is_array($tokens[$cursor]) && $tokens[$cursor][0] === T_CLASS) {
        for ($j = $cursor + 1; $j < $count; $j++) {
            if ($tokens[$j] === '(') {
                $j = php83SkipBalanced($tokens, $j, '(', ')');

                continue;
            }

            if ($tokens[$j] === '{') {
                return php83SkipBalanced($tokens, $j, '{', '}');
            }
        }

        return null;
    }

    $end = php83NewClassNameEnd($tokens, $cursor);

    if ($end === null) {
        return null;
    }

    $next = php83NextSignificant($tokens, $end);

    if ($next < $count && $tokens[$next] === '(') {
        return php83SkipBalanced($tokens, $next, '(', ')');
    }

    return $end;
}

function php83NewExpressionLines(string $source): array
{
    $tokens = token_get_all($source);
    $count = count($tokens);
    $findings = [];

    for ($i = 0; $i < $count; $i++) {
        $token = $tokens[$i];

        if (! is_array($token) || $token[0] !== T_NEW) {
            continue;
        }

        $end = php83NewExpressionEnd($tokens, php83NextSignificant($tokens, $i));

        if ($end === null) {
            continue;
        }

        $after = php83NextSignificant($tokens, $end);

        if ($after < $count && is_array($tokens[$after]) && in_array($tokens[$after][0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON], true)) {
            $findings[] = $token[2];
        }
    }

    return $findings;
}

function php83ProjectPhpFiles(): array
{
    $process = new Process(['git', '-C', base_path(), 'ls-files', '-z', '--', '*.php']);
    $process->mustRun();

    $paths = [];

    foreach (explode("\0", $process->getOutput()) as $path) {
        if ($path === '' || preg_match('#^(vendor|node_modules|storage)/#', $path)) {
            continue;
        }

        $paths[] = $path;
    }

    sort($paths);

    return $paths;
}

it('detects unparenthesised new-expression dereferences', function () {
    $fixtures = [
        "<?php\nnew Foo()->bar();\n" => [2],
        "<?php\nnew Foo(\$a, helper(\$b))->bar();\n" => [2],
        "<?php\nnew \\App\\Support\\Thing()?->run();\n" => [2],
        "<?php\nnew Foo(\n    1,\n)->bar();\n" => [2],
        "<?php\nnew Foo()->bar()->baz();\n" => [2],
        "<?php\nnew \$class()->method();\n" => [2],
        "<?php\nnew \$class()?->run();\n" => [2],
        "<?php\nnew Foo()::CONST;\n" => [2],
        "<?php\nnew Foo()::\$prop;\n" => [2],
        "<?php\nnew \$class()::CONST;\n" => [2],
        "<?php\nnew (Foo::class)()->bar();\n" => [2],
        "<?php\nnew Foo::\$bar()->baz();\n" => [2],
        "<?php\nnew \$class::\$method()->run();\n" => [2],
        "<?php\nnew class() {}::CONST;\n" => [2],
        "<?php\nnew \$\$class()->run();\n" => [2],
        "<?php\n\$x = new \$class(\n    1,\n)->method();\n" => [2],
    ];

    foreach ($fixtures as $source => $lines) {
        expect(php83NewExpressionLines($source))->toBe($lines, $source);
    }
});

it('allows parenthesised new expressions, plain construction, strings and comments', function () {
    $fixtures = [
        "<?php\n(new Foo())->bar();\n",
        "<?php\n(new \$class())->bar();\n",
        "<?php\n(new Foo)->bar();\n",
        "<?php\n(new \$class)->bar();\n",
        "<?php\n(new Foo())::CONST;\n",
        "<?php\n(new \$class())::CONST;\n",
        "<?php\n\$foo = new Foo();\n",
        "<?php\n(new Foo(\$a, helper(\$b)))->bar();\n",
        "<?php\nnew \$className();\n",
        "<?php\nnew static();\n",
        "<?php\nnew \$foo::\$bar;\n",
        "<?php\nnew \$foo::\$bar();\n",
        "<?php\nnew Foo::\$bar();\n",
        "<?php\nnew static::\$foo();\n",
        "<?php\nnew self::\$foo();\n",
        "<?php\nnew (Foo::class)();\n",
        "<?php\nnew (\$class)();\n",
        "<?php\nnew \$\$class();\n",
        "<?php\nnew \${'class'}();\n",
        "<?php\n\$text = 'new Foo()->bar()';\n",
        "<?php\n\$text = \"new Foo()->bar()\";\n",
        "<?php\n// new Foo()->bar()\n",
        "<?php\n/* new Foo()->bar() */\n",
        "<?php\n/** new Foo()->bar() */\n",
        "<?php\nnew class {\n    public function run(): void {}\n};\n",
    ];

    foreach ($fixtures as $source) {
        expect(php83NewExpressionLines($source))->toBe([], $source);
    }
});

it('finds no unparenthesised new-expression dereferences in tracked project PHP', function () {
    $files = php83ProjectPhpFiles();
    $violations = [];

    expect($files)->not->toBeEmpty();

    foreach ($files as $path) {
        foreach (php83NewExpressionLines((string) file_get_contents(base_path($path))) as $line) {
            $violations[] = "{$path}:{$line}";
        }
    }

    expect($violations)->toBe([]);
});
