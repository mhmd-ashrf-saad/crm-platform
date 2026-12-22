<?php

declare(strict_types=1);

/**
 * scripts/design-token-guard.php — check or regenerate the design-token guard baseline.
 *
 * Usage:
 *   php scripts/design-token-guard.php                  # check: exit 1 on any unbaselined literal
 *   php scripts/design-token-guard.php --write-baseline # rewrite tests/Fixtures/design-token-baseline.json
 *   php scripts/design-token-guard.php --help
 *
 * Standalone on purpose: no Composer autoload, no Laravel bootstrap, core PHP only. The Pest guard
 * (tests/Feature/DesignTokenGuardTest.php) loads the same scanner file, so the two can never
 * disagree about what counts. A `--write-baseline` run keeps the existing `reasons` map and exits 1
 * while a counted file still lacks a reason, so an exception cannot enter the baseline unjustified.
 */
$root = dirname(__DIR__);
$baselinePath = $root.'/tests/Fixtures/design-token-baseline.json';

require_once $root.'/tests/Support/design-token-guard.php';

$arguments = $argv ?? [];
$write = in_array('--write-baseline', $arguments, true);
$help = in_array('--help', $arguments, true) || in_array('-h', $arguments, true);

if ($help) {
    echo <<<'TXT'
Usage: php scripts/design-token-guard.php [--write-baseline] [--help]

  (no flag)         Scan the four view roots and every committed stylesheet outside the generated
                    token sheets, compare the counts with tests/Fixtures/design-token-baseline.json,
                    exit 1 on any file/pattern whose count grew or whose baseline entry has no reason.
  --write-baseline  Rewrite the baseline to the counts measured now, keeping the recorded reasons.
                    Exits 1 while any counted file still has no reason. Shrinks after deletions and
                    records a new justified exception (add its reason and its doc row too).
  --help            Print this text.

TXT;
    exit(0);
}

$mappedFamilies = designTokenGuardMappedFamilies($root.'/'.DESIGN_TOKEN_GUARD_TAILWIND_CONFIG);
$scan = designTokenGuardScan($root, $mappedFamilies);
$totals = [];

foreach ($scan['counts'] as $pattern => $counts) {
    $totals[$pattern] = array_sum($counts);
}

if ($write) {
    $existing = is_file($baselinePath)
        ? json_decode((string) file_get_contents($baselinePath), true)
        : [];
    $oldReasons = is_array($existing) && isset($existing['reasons']) && is_array($existing['reasons'])
        ? $existing['reasons']
        : [];

    $reasons = [];
    $missing = [];

    foreach ($scan['counts'] as $counts) {
        foreach (array_keys($counts) as $path) {
            $reason = trim((string) ($oldReasons[$path] ?? ''));

            if ($reason === '') {
                $missing[] = $path;

                continue;
            }

            $reasons[$path] = $reason;
        }
    }

    $reasons = array_intersect_key($reasons, $reasons);
    ksort($reasons);

    $document = [
        'generated_by' => 'php scripts/design-token-guard.php --write-baseline',
        'patterns' => $scan['counts'],
        'totals' => $totals,
        'reasons' => $reasons,
    ];

    file_put_contents(
        $baselinePath,
        json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n"
    );

    echo 'design-token guard: wrote '.substr($baselinePath, strlen($root) + 1)."\n";

    foreach ($totals as $pattern => $total) {
        printf("  %-26s %4d\n", $pattern, $total);
    }

    printf("  view files: %d, stylesheets: %d, unbaselined unmapped families: %s\n", count($scan['view_files']), count($scan['stylesheets']), implode(',', designTokenGuardUnmappedFamilies($mappedFamilies)));

    if ($missing !== []) {
        echo 'design-token guard: reasons missing for '.count($missing)." baseline file(s):\n";

        foreach ($missing as $path) {
            echo "  - {$path}\n";
        }

        exit(1);
    }

    exit(0);
}

if (! is_file($baselinePath)) {
    fwrite(STDERR, "design-token guard: baseline missing at tests/Fixtures/design-token-baseline.json\n");
    exit(1);
}

$baseline = json_decode((string) file_get_contents($baselinePath), true);

if (! is_array($baseline) || ! isset($baseline['patterns']) || ! is_array($baseline['patterns'])) {
    fwrite(STDERR, "design-token guard: baseline is not a JSON object with a patterns map\n");
    exit(1);
}

$violations = [];
$reasons = isset($baseline['reasons']) && is_array($baseline['reasons']) ? $baseline['reasons'] : [];

foreach (DESIGN_TOKEN_GUARD_PATTERNS as $pattern) {
    $allowed = isset($baseline['patterns'][$pattern]) && is_array($baseline['patterns'][$pattern])
        ? $baseline['patterns'][$pattern]
        : [];
    $actual = $scan['counts'][$pattern] ?? [];

    foreach ($actual as $path => $count) {
        $ceiling = (int) ($allowed[$path] ?? 0);

        if ($count > $ceiling) {
            $violations[] = sprintf('%s: %s has %d, baseline allows %d (+%d)', $pattern, $path, $count, $ceiling, $count - $ceiling);
        }
    }

    foreach (array_keys($actual) as $path) {
        if (trim((string) ($reasons[$path] ?? '')) === '') {
            $violations[] = sprintf('%s: %s has no reason in the baseline reasons map', $pattern, $path);
        }
    }
}

if ($violations !== []) {
    echo 'design-token guard: FAIL ('.count($violations)." violation(s))\n";

    foreach ($violations as $violation) {
        echo "  - {$violation}\n";
    }

    echo "Replace each literal with a token (see docs/design/design-system.md), or add a justified\n";
    echo "exception: record the reason in tests/Fixtures/design-token-baseline.json and add a row to the\n";
    echo "exception table in .agents/context/guides/design-token-guard.md.\n";

    exit(1);
}

printf(
    "design-token guard: PASS (%d patterns, %d view files, %d stylesheets, 0 unbaselined literals)\n",
    count(DESIGN_TOKEN_GUARD_PATTERNS),
    count($scan['view_files']),
    count($scan['stylesheets'])
);

exit(0);
