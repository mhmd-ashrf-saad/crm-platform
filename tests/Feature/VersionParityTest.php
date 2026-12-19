<?php

use Webkul\Core\Core;

it('heads the changelog with the version the code reports', function () {
    $headings = array_values(array_filter(
        file(base_path('CHANGELOG.md'), FILE_IGNORE_NEW_LINES) ?: [],
        fn (string $line) => str_starts_with($line, '## ')
    ));

    // A renamed heading would leave this test comparing two nulls and passing, so its shape is asserted too.
    expect($headings)->not->toBeEmpty()
        ->and($headings[0])->toMatch('/^## \*\*v\d+\.\d+\.\d+[^*]*\*\*$/');

    $released = array_values(array_filter($headings, fn (string $line) => ! str_contains($line, '(Upcoming)')));

    expect($released)->not->toBeEmpty();

    preg_match('/^## \*\*(v\d+\.\d+\.\d+)/', $released[0], $matches);

    expect($matches)->toHaveCount(2)
        ->and($matches[1])->toBe('v'.Core::SIJILNA_VERSION);
});
