<?php

require_once dirname(__DIR__).'/Support/bundle-external-urls.php';

it('fetches nothing from a host outside the allowlist in a committed bundle', function () {
    $public = dirname(__DIR__, 2).'/public';
    $files = bundleExternalAssetFiles($public);

    expect($files)->not->toBeEmpty();

    $violations = [];

    foreach ($files as $file) {
        $content = file_get_contents($file);

        // A NUL byte in the header means binary (woff, ico, ttf), where no reference can live.
        if (str_contains(substr($content, 0, 8192), "\0")) {
            continue;
        }

        $violations = array_merge(
            $violations,
            bundleExternalUrlViolations($content, str_replace($public.'/', '', $file))
        );
    }

    $this->assertSame([], $violations, "Committed bundles reference unlisted third-party hosts:\n  ".implode("\n  ", $violations));
});

it('trips on a CDN stylesheet import, the shape this guard exists to catch', function () {
    $historical = 'var css = "https://npmcdn.com/flatpickr/dist/themes/" + theme + ".css";';

    expect(bundleExternalUrlViolations($historical))->toHaveCount(1)
        ->and(bundleExternalUrlViolations($historical)[0])->toContain('https://npmcdn.com/flatpickr/dist/themes/');
});
