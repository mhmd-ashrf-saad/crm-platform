<?php

/**
 * Seed one inbox mail directly in the database, its body stored verbatim.
 *
 * The mail-thread `@security` cases need a body no sanitizer has touched yet: an incoming
 * attacker mail is stored as-is by the server, so the `v-safe-html` directive (DOMPurify) is the
 * only thing between it and the admin's session. Seeding through the composer cannot prove that —
 * TinyMCE's schema strips event handlers during `getContent()`, before the body is saved, so a
 * clean render then says nothing about DOMPurify. This helper writes the record straight through
 * `EmailRepository::create()`, which stores `reply` verbatim, and reads it back: a stored body
 * that differs from the payload in any way fails here, before the browser assertions, instead of
 * passing vacuously downstream.
 *
 * The body arrives on STDIN rather than as an argument: the payloads are HTML with quotes and
 * angle brackets, and an argv round-trip through a shell only adds ways for them to be mangled.
 *
 * WHICH DATABASE — the same rule as `ui-locale.php`, because the hazard is identical: the
 * bootstrap reads `.env`, so the default database is the live one, and a Playwright run aimed at
 * a scratch instance must never seed the live `emails` table.
 *
 *   - `--database=<name>` is required. There is no fallback to `.env`, because a fallback is what
 *     makes the live database the default answer.
 *   - The name is applied to `DB_DATABASE` in `$_ENV`, `$_SERVER` and `getenv()` before the
 *     application boots, so Laravel's own connection resolves to it.
 *   - After booting, the connection's database name is read back and compared with the requested
 *     one. A mismatch — a cached `bootstrap/cache/config.php` beating the environment, for
 *     instance — aborts before anything is written.
 *   - Naming the database `.env` configures is refused unless `--allow-env-database` is passed.
 *     Only the harness's `pinDatabase()` passes it, and only when the suite is driving the
 *     instance `.env` itself describes.
 *
 * Usage:
 *
 *     printf '%s' '<img src=x onerror="...">' | php seed-mail.php --database=sijilna_test "Subject"
 *
 * Answers one JSON line: {"id": <id>, "database": "<name>", "storedReply": "<body as stored>"}.
 */
$root = __DIR__;

while ($root !== dirname($root) && ! is_file($root.'/bootstrap/app.php')) {
    $root = dirname($root);
}

if (! is_file($root.'/bootstrap/app.php')) {
    fwrite(STDERR, 'Could not find the application root (a directory owning bootstrap/app.php) above '.__DIR__.".\n");

    exit(1);
}

require $root.'/vendor/autoload.php';

$database = null;
$allowEnvDatabase = false;
$subject = null;

foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--database=')) {
        $database = substr($argument, strlen('--database='));

        continue;
    }

    if ($argument === '--allow-env-database') {
        $allowEnvDatabase = true;

        continue;
    }

    if (str_starts_with($argument, '--')) {
        fwrite(STDERR, "unknown option {$argument}\nusage: php seed-mail.php --database=<name> [--allow-env-database] <subject> < body.html\n");

        exit(2);
    }

    if ($subject === null) {
        $subject = $argument;
    } else {
        fwrite(STDERR, "unexpected argument {$argument}\nusage: php seed-mail.php --database=<name> [--allow-env-database] <subject> < body.html\n");

        exit(2);
    }
}

$usage = "usage: php seed-mail.php --database=<name> [--allow-env-database] <subject> < body.html\n";

if ($database === null || $subject === null || $subject === '') {
    fwrite(STDERR, "refusing to seed without --database=<name> and a subject: the bootstrap would otherwise resolve .env's database, which is the live one.\n{$usage}");

    exit(2);
}

if (! preg_match('/^[A-Za-z0-9_]+$/', $database)) {
    fwrite(STDERR, "--database=\"{$database}\" is not a database name this helper will use.\n");

    exit(2);
}

$body = stream_get_contents(STDIN);

if ($body === false || $body === '') {
    fwrite(STDERR, "refusing to seed an empty body from STDIN: a case seeded with nothing proves nothing.\n{$usage}");

    exit(2);
}

/**
 * The database `.env` configures — the one this checkout's own instance reads. Read with one
 * regex, never used to connect: it is only compared against the requested database, so the
 * live-database refusal below holds even when the bootstrap would have resolved it.
 */
$envDatabase = (function () use ($root) {
    $path = $root.'/.env';

    if (! is_file($path)) {
        return null;
    }

    if (! preg_match('/^\s*(?:export\s+)?DB_DATABASE\s*=\s*(.*)$/m', (string) file_get_contents($path), $matches)) {
        return null;
    }

    $value = trim(trim($matches[1]), "\"'");

    return $value === '' ? null : $value;
})();

if ($envDatabase !== null && $database === $envDatabase && ! $allowEnvDatabase) {
    fwrite(STDERR, "refusing to seed database \"{$database}\": that is the database .env configures, and this helper is being asked without --allow-env-database.\n");

    exit(2);
}

/**
 * Point the bootstrap at the named database. All three carriers are set because Laravel's `env()`
 * repository reads `$_SERVER`/`$_ENV` while library code may ask `getenv()`.
 */
putenv("DB_DATABASE={$database}");
$_ENV['DB_DATABASE'] = $database;
$_SERVER['DB_DATABASE'] = $database;

$app = require $root.'/bootstrap/app.php';

/**
 * Resolved by name, not by class literal: this file is a standalone script that only has the
 * autoloader after the `require` above, and naming the classes as strings keeps that ordering
 * obvious to a reader and to any static analyser pointed at the harness.
 */
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

/**
 * Read back which database the application actually opened, and abort on a mismatch before
 * writing: a cached config beating the environment would otherwise seed the wrong database while
 * reporting success.
 */
$connected = $app->make('db')->connection()->getDatabaseName();

if ($connected !== $database) {
    fwrite(STDERR, "refusing to seed: asked for database \"{$database}\" but the application connected to \"{$connected}\". Clear the cached config (`php artisan config:clear`) and try again.\n");

    exit(1);
}

$uniqueId = 'e2e-'.bin2hex(random_bytes(8)).'@seed-mail';

$repository = $app->make('Webkul\Email\Repositories\EmailRepository');

$email = $repository->create([
    'subject' => $subject,
    'reply' => $body,
    'folders' => ['inbox'],
    'reply_to' => [],
    'unique_id' => $uniqueId,
    'message_id' => $uniqueId,
    'reference_ids' => [$uniqueId],
]);

$storedReply = $repository->find($email->id)?->reply;

if ($storedReply !== $body) {
    fwrite(STDERR, "refusing to report success: the stored body does not carry the payload verbatim, so the assertions downstream would test nothing.\n");

    exit(1);
}

echo json_encode(['id' => $email->id, 'database' => $connected, 'storedReply' => $storedReply])."\n";
