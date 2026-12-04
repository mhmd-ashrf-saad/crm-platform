<?php

require_once dirname(__DIR__).'/Support/blade-subresource-integrity.php';

it('keeps every third-party script and stylesheet in a blade behind an integrity hash', function () {
    $packages = dirname(__DIR__, 2).'/packages';
    $files = bladeSriViewFiles($packages);

    expect($files)->not->toBeEmpty();

    $violations = [];

    foreach ($files as $file) {
        $violations = array_merge(
            $violations,
            bladeSriViolations(file_get_contents($file), str_replace($packages.'/', '', $file))
        );
    }

    $this->assertSame([], $violations, "Blade templates load third-party assets with no integrity hash:\n  ".implode("\n  ", $violations));
});

it('trips on an unprotected CDN script, the shape this guard exists to catch', function () {
    $historical = <<<'BLADE'
        <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.30.0/codemirror.js"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.13.4/codemirror.css">
        BLADE;

    $violations = bladeSriViolations($historical);

    expect($violations)->toHaveCount(2)
        ->and($violations)->toContain('https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.30.0/codemirror.js');
});

it('accepts a pinned hash and passes over first-party and preconnect tags', function () {
    $guarded = <<<'BLADE'
        <script src="https://cdn.example.test/a.js" integrity="sha384-abc123+/=" crossorigin="anonymous"></script>
        <link rel="stylesheet" href="https://cdn.example.test/a.css" integrity="sha384-abc123+/=" crossorigin="anonymous">
        <link rel="preconnect" href="https://cdn.example.test" crossorigin>
        <link rel="stylesheet" href="{{ asset('fonts/web/fonts.css') }}">
        <script src="{{ vite()->asset('js/app.js') }}"></script>
        <script>console.log('inline');</script>
        {{-- <script src="https://cdn.example.test/commented-out.js"></script> --}}
        BLADE;

    expect(bladeSriViolations($guarded))->toBe([]);
});

it('no longer exempts a third-party font host, so self-hosting cannot silently regress', function () {
    $googleFonts = <<<'BLADE'
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter&display=swap">
        <link rel="stylesheet" href="https://fonts.gstatic.com/s/inter/v20/latin.woff2">
        BLADE;

    expect(bladeSriViolations($googleFonts))->toHaveCount(2);
});
