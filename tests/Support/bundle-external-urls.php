<?php

// Outside a test file so a past revision's bundle can be fed through it too.

// Host => why it is inert. No wildcards: an unlisted host must fail the guard.
function bundleExternalAllowedHosts(): array
{
    return [
        'www.w3.org' => 'XML, SVG, XHTML and MathML namespace identifiers; a browser never resolves them as URLs.',
        'vuejs.org' => 'Error and warning reference links inside Vue runtime messages.',
        'v3-migration.vuejs.org' => 'Migration-guide links inside Vue 2 compatibility warnings.',
        'github.com' => 'Source, licence and doc links in vendored library headers (Babel, DOMPurify, @kurkle/color, pusher-js).',
        'www.chartjs.org' => 'Chart.js licence banner comment.',
        'pusher.com' => 'pusher-js dependency-loader base; reached only by its own transport fallback, never by our code.',
        'js.pusher.com' => 'The same pusher-js dependency-loader CDN host, paired with the entry above.',
        'localhost' => 'Placeholder host in a vendored library, used only when there is no window location to read.',
    ];
}

function bundleExternalUrlViolations(string $content, string $label = ''): array
{
    $allowed = bundleExternalAllowedHosts();

    preg_match_all('~https?://[^\s"\'`<>()\\\\]+~i', $content, $matches);

    $violations = [];

    foreach (array_unique($matches[0]) as $url) {
        if (! preg_match('~^https?://([^/:?#]+)~i', $url, $host)) {
            continue;
        }

        if (isset($allowed[strtolower($host[1])])) {
            continue;
        }

        $violations[] = ($label === '' ? '' : $label.' -> ').$url;
    }

    sort($violations);

    return $violations;
}

function bundleExternalAssetFiles(string $publicPath): array
{
    $files = [];

    foreach (['admin', 'webform', 'installer'] as $package) {
        $root = $publicPath.'/'.$package.'/build/assets';

        if (! is_dir($root)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $files[] = $file->getPathname();
            }
        }
    }

    sort($files);

    return $files;
}
