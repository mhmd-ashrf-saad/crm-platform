<?php

// Outside a test file so a past revision's markup can be fed through it too.

function bladeSriAllowedStylesheetHosts(): array
{
    // Keyed by host: a per-request stylesheet can never carry one fixed hash.
    return [
        'fonts.googleapis.com' => 'Google serves UA-dependent CSS here, so no fixed hash validates; self-host the fonts instead.',
    ];
}

// The app's own Vite assets resolve to absolute URLs at render time; their hashes come from the build.
function bladeSriFirstPartyHosts(): array
{
    $hosts = ['localhost', '127.0.0.1'];

    if (function_exists('app') && app()->bound('config') && is_string($configured = app('config')->get('app.url'))) {
        $configured = parse_url($configured, PHP_URL_HOST);

        if ($configured) {
            $hosts[] = strtolower($configured);
        }
    }

    return array_unique($hosts);
}

function bladeSriViolations(string $markup, string $label = '', ?array $firstPartyHosts = null): array
{
    $firstPartyHosts ??= bladeSriFirstPartyHosts();

    $markup = preg_replace(['~\{\{--.*?--\}\}~s', '~<!--.*?-->~s'], '', $markup);

    preg_match_all('~<(script|link)\b[^>]*>~i', $markup, $tags, PREG_SET_ORDER);

    $allowedStylesheetHosts = bladeSriAllowedStylesheetHosts();
    $violations = [];

    foreach ($tags as [$tag, $name]) {
        $name = strtolower($name);

        if ($name === 'link' && ! preg_match('~\brel\s*=\s*"stylesheet"~i', $tag)) {
            continue;
        }

        $attribute = $name === 'script' ? 'src' : 'href';

        if (! preg_match('~\b'.$attribute.'\s*=\s*"([^"]*)"~i', $tag, $url)) {
            continue;
        }

        if (! preg_match('~^https?://~i', $url[1])) {
            continue;
        }

        if (preg_match('~^https?://([^/:?#]+)~i', $url[1], $host)
            && (isset($allowedStylesheetHosts[strtolower($host[1])])
                || in_array(strtolower($host[1]), $firstPartyHosts, true))) {
            continue;
        }

        if (preg_match('~\bintegrity\s*=\s*"sha(?:256|384|512)-[A-Za-z0-9+/]+={0,2}"~i', $tag)) {
            continue;
        }

        $violations[] = ($label === '' ? '' : $label.' -> ').$url[1];
    }

    sort($violations);

    return $violations;
}

function bladeSriViewFiles(string $packagesRoot): array
{
    $files = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($packagesRoot, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        $path = str_replace('\\', '/', $file->getPathname());

        if ($file->isFile() && str_ends_with($path, '.blade.php') && str_contains($path, '/Resources/views/')) {
            $files[] = $path;
        }
    }

    sort($files);

    return $files;
}
