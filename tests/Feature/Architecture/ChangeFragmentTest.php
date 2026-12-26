<?php

use Symfony\Component\Process\Process;

function changeFragmentRun(string $root, array $arguments = []): array
{
    $process = new Process([PHP_BINARY, base_path('scripts/assemble-changes.php'), ...$arguments, '--root='.$root]);
    $process->run();

    return [$process->getExitCode(), $process->getOutput(), $process->getErrorOutput()];
}

function changeFragmentRoot(array $files): string
{
    $root = sys_get_temp_dir().'/crm-change-fragments-'.bin2hex(random_bytes(6));

    foreach ($files as $relative => $content) {
        $path = $root.'/'.$relative;

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents($path, $content);
    }

    return $root;
}

function changeFragmentRemove(string $root): void
{
    if (! is_dir($root)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }

    rmdir($root);
}

function changeFragmentBaseFiles(array $changes = [], ?string $changelog = null, ?string $ledger = null): array
{
    return array_merge([
        'CHANGELOG.md' => $changelog ?? "# CHANGELOG for 2.2\n\nIntro.\n\n## **v2.2.8 (Upcoming)**\n\n* [fixed] Existing entry.\n\n## **v2.2.7 (16th of Oct 2026)**\n",
        '.agents/context/guides/rebrand-boundary.md' => $ledger ?? "# Rebrand Boundary\n\n## Recorded core edits\n\nEvery core upstream file this tree changes on purpose is listed here.\n\n| File | Change | Why it could not be an override |\n| ---- | ------ | ------------------------------- |\n| `README.md` | Rewritten | Not a loadable surface. |\n\nThe table lists the rebrand's own core edits.\n",
        'changes/README.md' => "# Change fragments\n",
    ], $changes);
}

it('passes --check on valid fragments without touching the ledgers or removing fragments', function () {
    $root = changeFragmentRoot(changeFragmentBaseFiles([
        'changes/crm-2222.2.md' => "* [feature] Added one thing.\n",
        'changes/crm-1111.1.core.md' => "| `packages/Webkul/Lead/src/Models/Lead.php` | Changed one accessor | The accessor has no override seam. |\n",
    ]));

    try {
        [$exit, $output, $error] = changeFragmentRun($root, ['--check']);

        expect($exit)->toBe(0)
            ->and($error)->toBe('')
            ->and($output)->toContain('2 fragment(s) valid')
            ->and($output)->toContain('1 changelog bullet(s)')
            ->and($output)->toContain('1 core row(s)')
            ->and(is_file($root.'/changes/crm-2222.2.md'))->toBeTrue()
            ->and(is_file($root.'/changes/crm-1111.1.core.md'))->toBeTrue()
            ->and(file_get_contents($root.'/CHANGELOG.md'))->toContain('Existing entry.')
            ->and(file_get_contents($root.'/CHANGELOG.md'))->not->toContain('Added one thing.')
            ->and(file_get_contents($root.'/.agents/context/guides/rebrand-boundary.md'))->not->toContain('Lead.php');
    } finally {
        changeFragmentRemove($root);
    }
});

it('rejects a malformed changelog fragment and writes nothing', function () {
    $root = changeFragmentRoot(changeFragmentBaseFiles([
        'changes/crm-1111.1.md' => "Not a bullet.\n",
    ]));
    $changelog = file_get_contents($root.'/CHANGELOG.md');

    try {
        [$exit, , $error] = changeFragmentRun($root);

        expect($exit)->toBe(1)
            ->and($error)->toContain('must start with "* ["')
            ->and(file_get_contents($root.'/CHANGELOG.md'))->toBe($changelog)
            ->and(is_file($root.'/changes/crm-1111.1.md'))->toBeTrue();
    } finally {
        changeFragmentRemove($root);
    }
});

it('rejects a malformed core row and writes nothing', function () {
    $root = changeFragmentRoot(changeFragmentBaseFiles([
        'changes/crm-1111.1.core.md' => "| `file.php` | only two columns |\n",
    ]));
    $ledger = file_get_contents($root.'/.agents/context/guides/rebrand-boundary.md');

    try {
        [$exit, , $error] = changeFragmentRun($root);

        expect($exit)->toBe(1)
            ->and($error)->toContain('must have 3 non-empty cells')
            ->and(file_get_contents($root.'/.agents/context/guides/rebrand-boundary.md'))->toBe($ledger)
            ->and(is_file($root.'/changes/crm-1111.1.core.md'))->toBeTrue();
    } finally {
        changeFragmentRemove($root);
    }
});

it('rejects a fragment whose filename stem is not a bead-ish slug', function () {
    $root = changeFragmentRoot(changeFragmentBaseFiles([
        'changes/NotABead.md' => "* [feature] Added one thing.\n",
    ]));

    try {
        [$exit, , $error] = changeFragmentRun($root, ['--check']);

        expect($exit)->toBe(1)
            ->and($error)->toContain('not a bead-ish slug');
    } finally {
        changeFragmentRemove($root);
    }
});

it('refuses to write when the target heading is missing', function () {
    $root = changeFragmentRoot(changeFragmentBaseFiles(
        ['changes/crm-1111.1.md' => "* [feature] Added one thing.\n"],
        "# CHANGELOG for 2.2\n\n## **v2.2.7 (16th of Oct 2026)**\n"
    ));
    $changelog = file_get_contents($root.'/CHANGELOG.md');

    try {
        [$exit, , $error] = changeFragmentRun($root);

        expect($exit)->toBe(1)
            ->and($error)->toContain('Upcoming')
            ->and(file_get_contents($root.'/CHANGELOG.md'))->toBe($changelog)
            ->and(is_file($root.'/changes/crm-1111.1.md'))->toBeTrue();
    } finally {
        changeFragmentRemove($root);
    }
});

it('inserts bullets under the Upcoming heading in filename order with blank lines between entries', function () {
    $root = changeFragmentRoot(changeFragmentBaseFiles([
        'changes/crm-3333.3.md' => "* [fixed] Third first.\n* [fixed] Third second.\n",
        'changes/crm-1111.1.md' => "* [feature] First.\n",
        'changes/crm-2222.2.md' => "* [fixed] Second.\n",
    ]));

    try {
        [$exit, $output, $error] = changeFragmentRun($root);

        expect($exit)->toBe(0)
            ->and($error)->toBe('')
            ->and($output)->toContain('inserted 4 changelog bullet(s)');

        $expected = "# CHANGELOG for 2.2\n\nIntro.\n\n## **v2.2.8 (Upcoming)**\n\n"
            ."* [feature] First.\n\n"
            ."* [fixed] Second.\n\n"
            ."* [fixed] Third first.\n\n"
            ."* [fixed] Third second.\n\n"
            ."* [fixed] Existing entry.\n\n"
            ."## **v2.2.7 (16th of Oct 2026)**\n";

        expect(file_get_contents($root.'/CHANGELOG.md'))->toBe($expected);
    } finally {
        changeFragmentRemove($root);
    }
});

it('appends core rows to the Recorded core edits table before its end', function () {
    $root = changeFragmentRoot(changeFragmentBaseFiles([
        'changes/crm-1111.1.core.md' => "| `packages/Webkul/Lead/src/Models/Lead.php` | Changed one accessor | The accessor has no override seam. |\n",
        'changes/crm-2222.2.core.md' => "| `packages/Webkul/Core/src/Core.php` | Changed one helper | The helper is called from core only. |\n",
    ]));

    try {
        [$exit, $output, $error] = changeFragmentRun($root);

        expect($exit)->toBe(0)
            ->and($error)->toBe('')
            ->and($output)->toContain('appended 2 core row(s)');

        $lines = file($root.'/.agents/context/guides/rebrand-boundary.md', FILE_IGNORE_NEW_LINES);

        expect($lines)->toContain('| `packages/Webkul/Lead/src/Models/Lead.php` | Changed one accessor | The accessor has no override seam. |')
            ->and($lines)->toContain('| `packages/Webkul/Core/src/Core.php` | Changed one helper | The helper is called from core only. |');

        $readme = array_search('| `README.md` | Rewritten | Not a loadable surface. |', $lines, true);
        $lead = array_search('| `packages/Webkul/Lead/src/Models/Lead.php` | Changed one accessor | The accessor has no override seam. |', $lines, true);
        $core = array_search('| `packages/Webkul/Core/src/Core.php` | Changed one helper | The helper is called from core only. |', $lines, true);
        $after = array_search("The table lists the rebrand's own core edits.", $lines, true);

        expect($lead)->toBe($readme + 1)
            ->and($core)->toBe($lead + 1)
            ->and($after)->toBe($core + 2);
    } finally {
        changeFragmentRemove($root);
    }
});

it('appends core rows after the final pipe block of a blank-line-separated table', function () {
    $ledger = "# Rebrand Boundary\n\n## Recorded core edits\n\nIntro.\n\n"
        ."| File | Change | Why it could not be an override |\n"
        ."| ---- | ------ | ------------------------------- |\n"
        ."| `README.md` | Rewritten | Not a loadable surface. |\n"
        ."\n"
        ."| `composer.json` | Name only | Project identity. |\n"
        ."\n"
        ."| `AGENTS.md` | Fork identity | Agent instructions. |\n"
        ."\n"
        ."The table lists the rebrand's own core edits.\n"
        ."\n"
        ."## Core edits outside the rebrand\n\nMore text.\n";

    $root = changeFragmentRoot(changeFragmentBaseFiles(
        ['changes/crm-1111.1.core.md' => "| `packages/Webkul/Lead/src/Models/Lead.php` | Changed one accessor | The accessor has no override seam. |\n"],
        null,
        $ledger
    ));

    try {
        [$exit, $output, $error] = changeFragmentRun($root);

        expect($exit)->toBe(0)
            ->and($error)->toBe('')
            ->and($output)->toContain('appended 1 core row(s)');

        $lines = file($root.'/.agents/context/guides/rebrand-boundary.md', FILE_IGNORE_NEW_LINES);
        $agents = array_search('| `AGENTS.md` | Fork identity | Agent instructions. |', $lines, true);
        $lead = array_search('| `packages/Webkul/Lead/src/Models/Lead.php` | Changed one accessor | The accessor has no override seam. |', $lines, true);
        $after = array_search("The table lists the rebrand's own core edits.", $lines, true);

        expect($lead)->toBe($agents + 1)
            ->and($after)->toBe($lead + 2);
    } finally {
        changeFragmentRemove($root);
    }
});

it('removes consumed fragments, keeps README, and is a no-op on a second run', function () {
    $root = changeFragmentRoot(changeFragmentBaseFiles([
        'changes/crm-1111.1.md' => "* [feature] Added one thing.\n",
        'changes/crm-1111.1.core.md' => "| `packages/Webkul/Lead/src/Models/Lead.php` | Changed one accessor | The accessor has no override seam. |\n",
    ]));

    try {
        [$firstExit, $firstOutput, $firstError] = changeFragmentRun($root);

        expect($firstExit)->toBe(0)
            ->and($firstError)->toBe('')
            ->and($firstOutput)->toContain('removed 2 fragment(s)')
            ->and(is_file($root.'/changes/crm-1111.1.md'))->toBeFalse()
            ->and(is_file($root.'/changes/crm-1111.1.core.md'))->toBeFalse()
            ->and(is_file($root.'/changes/README.md'))->toBeTrue();

        $changelog = file_get_contents($root.'/CHANGELOG.md');
        $ledger = file_get_contents($root.'/.agents/context/guides/rebrand-boundary.md');

        [$secondExit, $secondOutput, $secondError] = changeFragmentRun($root);

        expect($secondExit)->toBe(0)
            ->and($secondError)->toBe('')
            ->and($secondOutput)->toContain('no change fragments')
            ->and(file_get_contents($root.'/CHANGELOG.md'))->toBe($changelog)
            ->and(file_get_contents($root.'/.agents/context/guides/rebrand-boundary.md'))->toBe($ledger);

        [$checkExit] = changeFragmentRun($root, ['--check']);

        expect($checkExit)->toBe(0);
    } finally {
        changeFragmentRemove($root);
    }
});
