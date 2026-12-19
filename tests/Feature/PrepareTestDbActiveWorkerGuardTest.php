<?php

/**
 * `scripts/prepare-test-db.sh` in ensure mode used to drop every `{pin}_test_*`
 * schema on the MySQL server it could reach. Every worktree pins the same
 * `sijilna_test` and shares one server, so one lane running `make test-db`
 * dropped another lane's in-use `sijilna_test_test_*` worker databases mid
 * `pest --parallel` (crm-z9s). Ensure mode now refuses while a worker database
 * has a live connection, and `--check` reports the active ones.
 *
 * The probe database below is this test's own throwaway: created here, held
 * open by a second connection, and dropped here once that connection is
 * released. It is never another lane's worker, and the ensure case asserts
 * the probe survives the refused run, which is the behaviour under test.
 *
 * This file deliberately takes no database trait, like the installer fence
 * tests: it talks to the server over its own PDO connections, and DDL would
 * implicit-commit a surrounding transaction.
 */
beforeEach(function () {
    if (file_exists(base_path('bootstrap/cache/config.php'))) {
        $this->markTestSkipped('bootstrap/cache/config.php exists, so prepare-test-db.sh refuses before it can report or refuse on worker databases; clear it with: php artisan config:clear');
    }

    $this->pin = collect(
        preg_match_all('/name="DB_DATABASE"\s+value="([^"]+)"/', (string) file_get_contents(base_path('phpunit.xml')), $matches)
            ? $matches[1]
            : []
    )->last();
    expect($this->pin)->not->toBeEmpty();

    // A name no other lane uses: the pin, the worker infix, this bead, and a
    // per-run token so two lanes running this file at once hold different DBs.
    $this->probe = $this->pin.'_test_crmz9s'.bin2hex(random_bytes(4));

    /**
     * A connection to the server itself, with no database selected, root first
     * then the application user — the same order scripts/prepare-test-db.sh
     * tries, and the same helper InstallerTargetDatabaseTest uses.
     */
    $this->serverConnection = function (): PDO {
        $host = config('database.connections.mysql.host');
        $port = config('database.connections.mysql.port');

        $candidates = [];
        if ($rootPassword = env('DB_ROOT_PASSWORD')) {
            $candidates[] = ['root', $rootPassword];
        }
        $candidates[] = [config('database.connections.mysql.username'), config('database.connections.mysql.password')];

        $errors = [];
        foreach ($candidates as [$user, $password]) {
            try {
                return new PDO(
                    "mysql:host={$host};port={$port};charset=utf8mb4",
                    (string) $user,
                    (string) $password,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5],
                );
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        throw new RuntimeException('No credentials reached the MySQL server: '.implode(' / ', $errors));
    };

    $this->databaseExists = function (string $name): bool {
        $statement = ($this->serverConnection)()->prepare(
            'SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = ?'
        );
        $statement->execute([$name]);

        return ((int) $statement->fetchColumn()) > 0;
    };

    $server = ($this->serverConnection)();
    $server->exec('DROP DATABASE IF EXISTS `'.$this->probe.'`');
    $server->exec('CREATE DATABASE `'.$this->probe.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $appUser = (string) config('database.connections.mysql.username');
    if ($appUser !== '') {
        $server->exec('GRANT ALL PRIVILEGES ON `'.$this->probe.'`.* TO '.$server->quote($appUser)."@'%'");
        $server->exec('FLUSH PRIVILEGES');
    }

    /**
     * The held connection: a second PDO selected into the probe proves a live
     * session exists, the state a parallel worker presents to PROCESSLIST.
     */
    $host = config('database.connections.mysql.host');
    $port = config('database.connections.mysql.port');
    $this->heldConnection = new PDO(
        "mysql:host={$host};port={$port};dbname={$this->probe};charset=utf8mb4",
        $appUser,
        (string) config('database.connections.mysql.password'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5],
    );
    $this->heldConnection->exec('SELECT 1');

    $this->runScript = function (bool $check): array {
        $output = [];
        $status = 0;
        // The script resolves the live database from the exported environment before .env, and
        // refuses when it equals the phpunit.xml pin. CI writes a .env whose DB_DATABASE is the
        // pinned test name itself, so without this the pin guard fires first and neither case
        // reaches the worker check under test. `sijilna` is the conventional live name, distinct
        // from the pin; the script only compares names at this point.
        $command = 'DB_DATABASE=sijilna bash '.escapeshellarg(base_path('scripts/prepare-test-db.sh')).($check ? ' --check' : '').' 2>&1';
        exec($command, $output, $status);

        return [$status, implode("\n", $output)];
    };
});

afterEach(function () {
    $this->heldConnection = null;

    try {
        ($this->serverConnection)()->exec('DROP DATABASE IF EXISTS `'.$this->probe.'`');
    } catch (Throwable $e) {
        // The probe was never created, or the server is gone; nothing to clean up.
    }
});

it('reports a worker database with a live connection in --check and drops nothing', function () {
    [$status, $output] = ($this->runScript)(true);

    expect($status)->toBe(0)
        ->and($output)->toContain('check: active_worker_database='.$this->probe)
        ->and(($this->databaseExists)($this->probe))->toBeTrue();
});

it('refuses ensure mode while a worker database has a live connection', function () {
    [$status, $output] = ($this->runScript)(false);

    expect($status)->not->toBe(0)
        ->and($output)->toContain($this->probe)
        ->and($output)->toContain('live connections')
        ->and($output)->not->toContain('migrating and seeding')
        ->and(($this->databaseExists)($this->probe))->toBeTrue();
});
