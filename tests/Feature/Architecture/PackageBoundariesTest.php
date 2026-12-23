<?php

function architecturePackageDirs(): array
{
    $packages = [];

    foreach (glob(base_path('packages/Webkul/*'), GLOB_ONLYDIR) as $dir) {
        $packages[basename($dir)] = $dir;
    }

    ksort($packages);

    return $packages;
}

function architecturePackageManifest(string $dir): ?array
{
    $path = $dir.'/composer.json';

    if (! is_file($path)) {
        return null;
    }

    $manifest = json_decode((string) file_get_contents($path), true);

    return is_array($manifest) ? $manifest : null;
}

function architecturePackageImports(string $dir, string $package): array
{
    $imports = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir.'/src', FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $contents = (string) file_get_contents($file->getPathname());
        $tokens = token_get_all($contents);

        if (str_contains($contents, 'Sijilna\\Ui')) {
            $imports['Sijilna\\Ui'] = true;
        }

        foreach ($tokens as $index => $token) {
            if (! is_array($token) || $token[0] !== T_USE) {
                continue;
            }

            $name = '';
            $count = count($tokens);

            for ($next = $index + 1; $next < $count; $next++) {
                $part = $tokens[$next];

                if ($part === ';' || $part === '{') {
                    break;
                }

                if (is_array($part)) {
                    if (in_array($part[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                        continue;
                    }

                    if (in_array($part[0], [T_STRING, T_NAME_QUALIFIED, T_NS_SEPARATOR], true)) {
                        $name .= $part[1];

                        continue;
                    }
                } elseif ($part === '\\') {
                    $name .= $part;

                    continue;
                }

                break;
            }

            if (preg_match('/^(Webkul\\\\[A-Za-z0-9_]+)(?:\\\\|$)/', $name, $matches)) {
                if ($matches[1] !== 'Webkul\\'.$package) {
                    $imports[$matches[1]] = true;
                }
            }
        }
    }

    ksort($imports);

    return array_keys($imports);
}

function architectureNamespaceRequires(): array
{
    $map = [];

    foreach (architecturePackageDirs() as $package => $dir) {
        $map['Webkul\\'.$package] = architecturePackageManifest($dir)['name'] ?? null;
    }

    $map['Sijilna\\Ui'] = 'sijilna/laravel-ui';

    return $map;
}

it('gives every Webkul package a valid manifest with its PSR-4 autoload and provider', function () {
    $packages = architecturePackageDirs();

    expect($packages)->not->toBeEmpty();

    foreach ($packages as $package => $dir) {
        $manifest = architecturePackageManifest($dir);

        expect($manifest)->not->toBeNull("packages/Webkul/{$package}/composer.json is missing or invalid JSON");

        expect($manifest['name'] ?? null)->toBe('sijilna/laravel-'.strtolower($package))
            ->and($manifest['license'] ?? null)->toBe('MIT')
            ->and($manifest['autoload']['psr-4']['Webkul\\'.$package.'\\'] ?? null)->toBe('src/')
            ->and($manifest['minimum-stability'] ?? null)->toBe('dev');

        $providers = $manifest['extra']['laravel']['providers'] ?? [];

        expect($providers)->not->toBeEmpty();

        foreach ($providers as $provider) {
            $path = $dir.'/src/'.str_replace('\\', '/', substr($provider, strlen('Webkul\\'.$package.'\\'))).'.php';

            expect(is_file($path))->toBeTrue("{$package} provider {$provider} has no file at {$path}");
        }
    }
});

it('declares every Webkul import in the importing package manifest', function () {
    $requires = architectureNamespaceRequires();
    $missing = [];

    foreach (architecturePackageDirs() as $package => $dir) {
        $manifest = architecturePackageManifest($dir);
        $declared = array_keys($manifest['require'] ?? []);

        foreach (architecturePackageImports($dir, $package) as $namespace) {
            $required = $requires[$namespace] ?? null;

            if ($required === null) {
                $missing[] = "{$package} imports {$namespace}, which has no package manifest";

                continue;
            }

            if (! in_array($required, $declared, true)) {
                $missing[] = "{$package} imports {$namespace} but does not require {$required}";
            }
        }
    }

    expect($missing)->toBe([]);
});

it('does not declare internal package requirements that are never imported', function () {
    $requires = architectureNamespaceRequires();
    $extra = [];

    foreach (architecturePackageDirs() as $package => $dir) {
        $manifest = architecturePackageManifest($dir);
        $imports = architecturePackageImports($dir, $package);
        $importedRequires = [];

        foreach ($imports as $namespace) {
            if (isset($requires[$namespace])) {
                $importedRequires[] = $requires[$namespace];
            }
        }

        foreach (array_keys($manifest['require'] ?? []) as $required) {
            if (! str_starts_with($required, 'sijilna/')) {
                continue;
            }

            if (! in_array($required, $importedRequires, true)) {
                $extra[] = "{$package} requires {$required} without importing it";
            }
        }
    }

    expect(array_values(array_unique($extra)))->toBe([]);
});

it('has no dangling Webkul Contract namespace in package sources', function () {
    $dangling = [];

    foreach (architecturePackageDirs() as $dir) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir.'/src', FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            if (str_contains((string) file_get_contents($file->getPathname()), 'Webkul\\Contract')) {
                $dangling[] = $file->getPathname();
            }
        }
    }

    expect($dangling)->toBe([]);
});
