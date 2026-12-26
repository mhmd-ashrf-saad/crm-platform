<?php

use Symfony\Component\Process\Process;

function runtimeEnvIsTrivia($token): bool
{
    return is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
}

function runtimeEnvNext(array $tokens, int $index): ?int
{
    for ($i = $index + 1, $count = count($tokens); $i < $count; $i++) {
        if (! runtimeEnvIsTrivia($tokens[$i])) {
            return $i;
        }
    }

    return null;
}

function runtimeEnvPrevious(array $tokens, int $index): ?int
{
    for ($i = $index - 1; $i >= 0; $i--) {
        if (! runtimeEnvIsTrivia($tokens[$i])) {
            return $i;
        }
    }

    return null;
}

function runtimeEnvCallsInPhp(string $source): array
{
    $tokens = token_get_all($source);
    $calls = [];

    foreach ($tokens as $index => $token) {
        if (! is_array($token) || ! in_array($token[0], [T_STRING, T_NAME_FULLY_QUALIFIED], true)) {
            continue;
        }

        if (strtolower(ltrim($token[1], '\\')) !== 'env') {
            continue;
        }

        $next = runtimeEnvNext($tokens, $index);

        if ($next === null || $tokens[$next] !== '(') {
            continue;
        }

        $previous = runtimeEnvPrevious($tokens, $index);

        if ($previous !== null) {
            $before = $tokens[$previous];

            if ($before === '->' || $before === '::' || $before === '?->') {
                continue;
            }

            if (is_array($before) && in_array($before[0], [T_FUNCTION, T_FN, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_NEW], true)) {
                continue;
            }
        }

        $calls[] = $token[2];
    }

    return $calls;
}

function runtimeEnvBlankComments(string $source, string $pattern): string
{
    return preg_replace_callback(
        $pattern,
        fn ($matches) => str_repeat("\n", substr_count($matches[0], "\n")),
        $source
    ) ?? $source;
}

function runtimeEnvCallsInBlade(string $source): array
{
    $source = runtimeEnvBlankComments($source, '/\{\{--.*?--\}\}/s');
    $source = runtimeEnvBlankComments($source, '/<!--.*?-->/s');

    if (! preg_match_all('/(?<![A-Za-z0-9_$>:\\\\])\\\\?\benv\s*\(/i', $source, $matches, PREG_OFFSET_CAPTURE)) {
        return [];
    }

    return array_map(
        fn ($match) => substr_count(substr($source, 0, $match[1]), "\n") + 1,
        $matches[0]
    );
}

function runtimeEnvCalls(string $path, string $source): array
{
    return str_ends_with($path, '.blade.php')
        ? runtimeEnvCallsInBlade($source)
        : runtimeEnvCallsInPhp($source);
}

function runtimeEnvProjectFiles(): array
{
    $process = new Process(['git', '-C', base_path(), 'ls-files', '-z', '--', '*.php']);
    $process->mustRun();

    $files = [];

    foreach (explode("\0", $process->getOutput()) as $path) {
        if ($path === '') {
            continue;
        }

        $segments = array_map('strtolower', explode('/', $path));

        if (array_intersect($segments, ['config', 'tests', 'vendor', 'node_modules', 'storage']) !== []) {
            continue;
        }

        $files[] = $path;
    }

    sort($files);

    return $files;
}

it('detects env() calls in PHP tokens but ignores comments, strings and methods', function () {
    $comment = "// env('COMMENTED_OUT') and env('BLOCK_COMMENT') are not calls";
    $source = "<?php\n{$comment}\n".<<<'PHP'
        $url = 'env("IN_STRING")';
        $a = env('APP_URL');
        $b = \env('APP_ENV');
        $c = ENV('UPPER_CASE');
        $d = $object->env('METHOD');
        $e = Foo::env('STATIC');
        function env($name) {}
        PHP;

    expect(runtimeEnvCallsInPhp($source))->toBe([4, 5, 6]);
});

it('detects env() calls in blade expressions but ignores blade and HTML comments', function () {
    $source = <<<'BLADE'
        {{-- {{ env('BLADE_COMMENT') }} --}}
        <!-- env('HTML_COMMENT') -->
        <p>{{ env('MIXED_IN_VIEW') }}</p>
        @php($x = env('PHP_DIRECTIVE'))
        <p>{{ \env('FULLY_QUALIFIED_VIEW') }}</p>
        <p>{{ \Foo\env('NAMESPACED_VIEW') }}</p>
        BLADE;

    expect(runtimeEnvCallsInBlade($source))->toBe([3, 4, 5]);
});

it('finds no runtime env() calls outside configuration files', function () {
    $files = runtimeEnvProjectFiles();
    $violations = [];

    expect($files)->not->toBeEmpty()
        ->toContain('app/Providers/AppServiceProvider.php')
        ->toContain('packages/Webkul/Installer/src/Console/Commands/Installer.php')
        ->not->toContain('config/app.php')
        ->not->toContain('packages/Webkul/Core/src/Config/sanctum.php');

    foreach ($files as $path) {
        foreach (runtimeEnvCalls($path, (string) file_get_contents(base_path($path))) as $line) {
            $violations[] = "{$path}:{$line}";
        }
    }

    expect($violations)->toBe([]);
});
