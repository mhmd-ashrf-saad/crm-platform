<?php

declare(strict_types=1);

const ASSEMBLE_CHANGELOG = 'CHANGELOG.md';
const ASSEMBLE_CORE_LEDGER = '.agents/context/guides/rebrand-boundary.md';
const ASSEMBLE_CORE_HEADING = '## Recorded core edits';
const ASSEMBLE_BEAD_PATTERN = '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)+(?:\.[a-z0-9]+)*$/';

function assembleChangesParseArgs(array $argv): array
{
    $options = ['check' => false, 'root' => dirname(__DIR__), 'help' => false];

    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--check') {
            $options['check'] = true;
        } elseif (str_starts_with($arg, '--root=')) {
            $options['root'] = substr($arg, strlen('--root='));
        } elseif ($arg === '--help' || $arg === '-h') {
            $options['help'] = true;
        } else {
            throw new InvalidArgumentException("unknown option: {$arg}");
        }
    }

    if ($options['help']) {
        return $options;
    }

    if ($options['root'] === '') {
        throw new InvalidArgumentException('--root must not be empty');
    }

    $resolved = realpath($options['root']);

    if ($resolved === false || ! is_dir($resolved)) {
        throw new InvalidArgumentException("root directory not found: {$options['root']}");
    }

    $options['root'] = $resolved;

    return $options;
}

function assembleChangesSplitRow(string $line): array
{
    $trimmed = trim($line);
    $inner = substr($trimmed, 1, -1);
    $cells = [];
    $buffer = '';
    $inCode = false;
    $length = strlen($inner);

    for ($i = 0; $i < $length; $i++) {
        $char = $inner[$i];

        if ($char === '\\' && $i + 1 < $length && $inner[$i + 1] === '|') {
            $buffer .= '|';
            $i++;

            continue;
        }

        if ($char === '`') {
            $inCode = ! $inCode;
        }

        if ($char === '|' && ! $inCode) {
            $cells[] = trim($buffer);
            $buffer = '';

            continue;
        }

        $buffer .= $char;
    }

    $cells[] = trim($buffer);

    return $cells;
}

function assembleChangesCollectFragments(string $changesDir, array &$errors): array
{
    $paths = glob($changesDir.'/*.md') ?: [];
    sort($paths, SORT_STRING);

    $fragments = ['changelog' => [], 'core' => [], 'paths' => []];

    foreach ($paths as $path) {
        if (! is_file($path)) {
            continue;
        }

        $name = basename($path);

        if (strcasecmp($name, 'README.md') === 0) {
            continue;
        }

        if (str_ends_with($name, '.core.md')) {
            $kind = 'core';
            $stem = substr($name, 0, -strlen('.core.md'));
        } elseif (str_ends_with($name, '.md')) {
            $kind = 'changelog';
            $stem = substr($name, 0, -strlen('.md'));
        } else {
            continue;
        }

        if (! preg_match(ASSEMBLE_BEAD_PATTERN, $stem)) {
            $errors[] = "changes/{$name}: filename stem '{$stem}' is not a bead-ish slug";
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            $errors[] = "changes/{$name}: unreadable";

            continue;
        }

        $lines = [];
        $blank = true;

        foreach (preg_split('/\r\n|\r|\n/', $contents) as $index => $line) {
            $line = rtrim($line);

            if ($line === '') {
                continue;
            }

            $blank = false;

            if ($kind === 'changelog') {
                if (! str_starts_with($line, '* [')) {
                    $errors[] = 'changes/'.$name.': line '.($index + 1).' must start with "* ["';

                    continue;
                }

                if (! preg_match('/^\* \[[a-z][a-z0-9-]*\] \S/', $line)) {
                    $errors[] = 'changes/'.$name.': line '.($index + 1).' must be "* [tag] " followed by text';

                    continue;
                }
            } else {
                if (! str_starts_with($line, '|') || ! str_ends_with($line, '|')) {
                    $errors[] = 'changes/'.$name.': line '.($index + 1).' must be a table row starting and ending with "|"';

                    continue;
                }

                $cells = assembleChangesSplitRow($line);

                if (count($cells) !== 3 || in_array('', $cells, true)) {
                    $errors[] = 'changes/'.$name.': line '.($index + 1).' must have 3 non-empty cells (File | Change | Why it could not be an override)';

                    continue;
                }

                if ($cells[0] === 'File' || ! preg_match('/[A-Za-z0-9]/', $cells[0])) {
                    $errors[] = 'changes/'.$name.': line '.($index + 1).' must be a data row, not a header or separator';

                    continue;
                }
            }

            $lines[] = $line;
        }

        if ($blank) {
            $errors[] = "changes/{$name}: fragment is empty";

            continue;
        }

        $fragments[$kind][] = ['name' => $name, 'lines' => $lines];
        $fragments['paths'][] = $path;
    }

    return $fragments;
}

function assembleChangesUpcoming(string $content, array $bullets, ?string &$error): ?string
{
    $parts = explode("\n", $content);
    $trailingNewline = str_ends_with($content, "\n");

    if ($trailingNewline) {
        array_pop($parts);
    }

    $heading = null;

    foreach ($parts as $index => $line) {
        if (preg_match('/^## \*\*v\S+ \(Upcoming\)\*\*$/', rtrim($line))) {
            $heading = $index;

            break;
        }
    }

    if ($heading === null) {
        $error = 'no "## **v… (Upcoming)**" heading in '.ASSEMBLE_CHANGELOG;

        return null;
    }

    $insertAt = $heading + 1;

    if (isset($parts[$insertAt]) && trim($parts[$insertAt]) === '') {
        $insertAt++;
    } else {
        array_splice($parts, $heading + 1, 0, ['']);
        $insertAt = $heading + 2;
    }

    $block = [];

    foreach ($bullets as $bullet) {
        $block[] = $bullet;
        $block[] = '';
    }

    if ($insertAt >= count($parts)) {
        array_pop($block);
    }

    array_splice($parts, $insertAt, 0, $block);

    $result = implode("\n", $parts);

    if ($trailingNewline && ! str_ends_with($result, "\n")) {
        $result .= "\n";
    }

    return $result;
}

function assembleChangesAppendCoreRows(string $content, array $rows, ?string &$error): ?string
{
    $parts = explode("\n", $content);
    $trailingNewline = str_ends_with($content, "\n");

    if ($trailingNewline) {
        array_pop($parts);
    }

    $heading = null;

    foreach ($parts as $index => $line) {
        if (trim($line) === ASSEMBLE_CORE_HEADING) {
            $heading = $index;

            break;
        }
    }

    if ($heading === null) {
        $error = 'no "'.ASSEMBLE_CORE_HEADING.'" heading in '.ASSEMBLE_CORE_LEDGER;

        return null;
    }

    $count = count($parts);
    $header = null;

    for ($i = $heading + 1; $i < $count; $i++) {
        if (str_starts_with(ltrim($parts[$i]), '|')) {
            $header = $i;

            break;
        }
    }

    $separatorOk = $header !== null
        && isset($parts[$header + 1])
        && preg_match('/^\|[\s:\-|]+\|$/', trim($parts[$header + 1])) === 1
        && str_contains($parts[$header + 1], '-');

    if (! $separatorOk) {
        $error = 'no table with a separator row under "'.ASSEMBLE_CORE_HEADING.'" in '.ASSEMBLE_CORE_LEDGER;

        return null;
    }

    $lastRow = $header + 1;

    for ($i = $header + 2; $i < $count; $i++) {
        $line = ltrim($parts[$i]);

        if (str_starts_with($line, '#')) {
            break;
        }

        if (str_starts_with($line, '|')) {
            $lastRow = $i;
        }
    }

    array_splice($parts, $lastRow + 1, 0, $rows);

    $result = implode("\n", $parts);

    if ($trailingNewline && ! str_ends_with($result, "\n")) {
        $result .= "\n";
    }

    return $result;
}

function assembleChangesWriteFile(string $path, string $content): bool
{
    $temp = $path.'.assemble-'.getmypid().'.tmp';

    if (file_put_contents($temp, $content) !== strlen($content)) {
        @unlink($temp);

        return false;
    }

    if (! @rename($temp, $path)) {
        @unlink($temp);

        return false;
    }

    return true;
}

function assembleChangesRun(array $argv): int
{
    if (in_array('--help', array_slice($argv, 1), true) || in_array('-h', array_slice($argv, 1), true)) {
        fwrite(STDOUT, "Usage: php scripts/assemble-changes.php [--check] [--root=<path>]\n");

        return 0;
    }

    try {
        $options = assembleChangesParseArgs($argv);
    } catch (InvalidArgumentException $exception) {
        fwrite(STDERR, 'assemble-changes: '.$exception->getMessage()."\n");

        return 2;
    }

    $root = $options['root'];
    $changesDir = $root.'/changes';

    if (! is_dir($changesDir)) {
        fwrite(STDERR, "assemble-changes: changes directory not found: {$changesDir}\n");

        return 1;
    }

    $errors = [];
    $fragments = assembleChangesCollectFragments($changesDir, $errors);

    $bullets = [];
    $rows = [];

    foreach ($fragments['changelog'] as $fragment) {
        foreach ($fragment['lines'] as $line) {
            $bullets[] = $line;
        }
    }

    foreach ($fragments['core'] as $fragment) {
        foreach ($fragment['lines'] as $line) {
            $rows[] = $line;
        }
    }

    $changelogPath = $root.'/'.ASSEMBLE_CHANGELOG;
    $corePath = $root.'/'.ASSEMBLE_CORE_LEDGER;
    $existingChangelog = null;
    $existingCore = null;
    $newChangelog = null;
    $newCore = null;

    if ($bullets !== []) {
        $content = is_file($changelogPath) ? file_get_contents($changelogPath) : false;

        if ($content === false) {
            $errors[] = ASSEMBLE_CHANGELOG.' is missing or unreadable';
        } else {
            $existingChangelog = $content;
            $error = null;
            $newChangelog = assembleChangesUpcoming($content, $bullets, $error);

            if ($newChangelog === null) {
                $errors[] = (string) $error;
            }
        }
    }

    if ($rows !== []) {
        $content = is_file($corePath) ? file_get_contents($corePath) : false;

        if ($content === false) {
            $errors[] = ASSEMBLE_CORE_LEDGER.' is missing or unreadable';
        } else {
            $existingCore = $content;
            $error = null;
            $newCore = assembleChangesAppendCoreRows($content, $rows, $error);

            if ($newCore === null) {
                $errors[] = (string) $error;
            }
        }
    }

    if ($errors !== []) {
        foreach ($errors as $error) {
            fwrite(STDERR, 'assemble-changes: '.$error."\n");
        }

        return 1;
    }

    $fragmentCount = count($fragments['paths']);

    if ($options['check']) {
        if ($fragmentCount === 0) {
            fwrite(STDOUT, "changes-check: no change fragments\n");

            return 0;
        }

        fwrite(STDOUT, "changes-check: {$fragmentCount} fragment(s) valid (".count($bullets).' changelog bullet(s), '.count($rows)." core row(s))\n");

        return 0;
    }

    if ($fragmentCount === 0) {
        fwrite(STDOUT, "assemble-changes: no change fragments to assemble\n");

        return 0;
    }

    if ($newChangelog !== null && $newChangelog !== $existingChangelog) {
        if (! assembleChangesWriteFile($changelogPath, $newChangelog)) {
            fwrite(STDERR, 'assemble-changes: failed to write '.ASSEMBLE_CHANGELOG."\n");

            return 1;
        }
    }

    if ($newCore !== null && $newCore !== $existingCore) {
        if (! assembleChangesWriteFile($corePath, $newCore)) {
            fwrite(STDERR, 'assemble-changes: failed to write '.ASSEMBLE_CORE_LEDGER."\n");

            return 1;
        }
    }

    $removed = 0;

    foreach ($fragments['paths'] as $path) {
        if (is_file($path) && ! @unlink($path)) {
            fwrite(STDERR, 'assemble-changes: failed to remove consumed fragment '.$path."\n");

            return 1;
        }

        $removed++;
    }

    fwrite(STDOUT, 'assemble-changes: inserted '.count($bullets).' changelog bullet(s) and appended '.count($rows).' core row(s); removed '.$removed." fragment(s)\n");

    return 0;
}

exit(assembleChangesRun($argv));
