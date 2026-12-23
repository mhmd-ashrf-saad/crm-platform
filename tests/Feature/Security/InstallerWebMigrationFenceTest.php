<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Webkul\Installer\Helpers\DatabaseManager;

function rkfScratchServer(): PDO
{
    static $server = null;

    if ($server instanceof PDO) {
        return $server;
    }

    $host = config('database.connections.mysql.host');
    $port = config('database.connections.mysql.port');

    if ($rootPassword = env('DB_ROOT_PASSWORD')) {
        try {
            return $server = new PDO(
                "mysql:host={$host};port={$port};charset=utf8mb4",
                'root',
                (string) $rootPassword,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
            );
        } catch (Throwable $e) {
            $reason = $e->getMessage();
        }
    }

    throw new RuntimeException('The MySQL root credentials did not reach the server: '.($reason ?? 'DB_ROOT_PASSWORD is not set'));
}

function rkfPinnedDatabase(): string
{
    return (string) (env('DB_DATABASE') ?: 'sijilna_test_rkf');
}

function rkfDotEnvDatabase(): string
{
    $line = collect(file(base_path('.env'), FILE_IGNORE_NEW_LINES))
        ->first(fn (string $row) => str_starts_with($row, 'DB_DATABASE='));

    return trim(substr($line, strlen('DB_DATABASE=')), "\"'");
}

function rkfCountTables(string $database): int
{
    $statement = rkfScratchServer()->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?');

    $statement->execute([$database]);

    return (int) $statement->fetchColumn();
}

function rkfCreateScratch(): string
{
    $name = 'sijilna_rkf_scratch_'.bin2hex(random_bytes(4));

    expect($name)->toMatch('/^sijilna_rkf_scratch_[0-9a-f]{8}$/');

    $server = rkfScratchServer();

    $server->exec("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // Without the grant every probe fails to connect, reads as "no data", and lets the fence pass.
    if ($user = config('database.connections.mysql.username')) {
        $server->exec("GRANT ALL PRIVILEGES ON `{$name}`.* TO ".$server->quote($user)."@'%'");
        $server->exec('FLUSH PRIVILEGES');
    }

    return $name;
}

function rkfDropScratch(string $name): void
{
    if (! preg_match('/^sijilna_rkf_scratch_[0-9a-f]{8}$/', $name)) {
        throw new RuntimeException("Refusing to drop \"{$name}\": it is not a scratch database of this test.");
    }

    try {
        rkfScratchServer()->exec("DROP DATABASE IF EXISTS `{$name}`");
    } catch (Throwable) {
        // Already gone, or the server is unreachable; nothing left to clean up.
    }
}

function rkfUseDatabase(string $name): void
{
    config(['database.connections.mysql.database' => $name]);

    DB::purge('mysql');
}

function rkfPostRunMigration(TestCase $case): TestResponse
{
    return $case->postJson('/install/api/run-migration');
}

function rkfScratchStorage(): string
{
    return sys_get_temp_dir().'/sijilna-rkf-fence-'.getmypid();
}

beforeEach(function () {
    $storage = rkfScratchStorage();

    if (! is_dir($storage)) {
        mkdir($storage, 0777, true);
    }

    app()->useStoragePath($storage);
});

afterEach(function () {
    rkfUseDatabase(rkfPinnedDatabase());

    app()->useStoragePath(base_path('storage'));

    $storage = rkfScratchStorage();

    @unlink($storage.'/installed');
    @unlink($storage.'/installing');
    @rmdir($storage);
});

it('refuses to migrate a database that reports installation completed', function () {
    $scratch = rkfCreateScratch();

    try {
        $server = rkfScratchServer();

        $server->exec("CREATE TABLE `{$scratch}`.`core_config` (id INT PRIMARY KEY, code VARCHAR(191), value TEXT)");
        $server->exec("INSERT INTO `{$scratch}`.`core_config` VALUES (1, 'installation.completed', '1')");
        $server->exec("CREATE TABLE `{$scratch}`.`leads` (id INT PRIMARY KEY)");
        $server->exec("INSERT INTO `{$scratch}`.`leads` VALUES (1)");

        rkfUseDatabase($scratch);

        $before = rkfCountTables($scratch);

        expect($scratch)->toMatch('/^sijilna_rkf_scratch_[0-9a-f]{8}$/')
            ->and($before)->toBe(2);

        $response = app(DatabaseManager::class)->migration();

        $body = $response->getData(true);

        expect($response->getStatusCode())->toBe(409)
            ->and($body['error'])->toBeString()
            ->and($body['error'])->toContain($scratch)
            ->and($body['error'])->toContain('installation.completed recorded')
            ->and(rkfCountTables($scratch))->toBe($before)
            ->and((int) $server->query("SELECT COUNT(*) FROM `{$scratch}`.`leads`")->fetchColumn())->toBe(1);
    } finally {
        rkfUseDatabase(rkfPinnedDatabase());

        rkfDropScratch($scratch);
    }
});

it('refuses to migrate a database that holds administrator rows, even mid-installation', function () {
    $scratch = rkfCreateScratch();

    try {
        $server = rkfScratchServer();

        $server->exec("CREATE TABLE `{$scratch}`.`users` (id INT PRIMARY KEY, email VARCHAR(191))");
        $server->exec("INSERT INTO `{$scratch}`.`users` VALUES (1, 'admin@client.test')");

        rkfUseDatabase($scratch);

        // The in-progress marker is the hole: it makes isInstallationComplete() false, so the
        // middleware admits the wizard on a database that already holds an administrator.
        app(DatabaseManager::class)->markInstallationInProgress();

        expect(file_exists(storage_path('installing')))->toBeTrue()
            ->and(app(DatabaseManager::class)->isInstallationComplete())->toBeFalse();

        $before = rkfCountTables($scratch);

        expect($scratch)->toMatch('/^sijilna_rkf_scratch_[0-9a-f]{8}$/');

        $response = app(DatabaseManager::class)->migration();

        $body = $response->getData(true);

        expect($response->getStatusCode())->toBe(409)
            ->and($body['error'])->toContain('administrator rows present')
            ->and(rkfCountTables($scratch))->toBe($before)
            ->and((int) $server->query("SELECT COUNT(*) FROM `{$scratch}`.`users`")->fetchColumn())->toBe(1);
    } finally {
        rkfUseDatabase(rkfPinnedDatabase());

        app(DatabaseManager::class)->clearInstallationInProgress();

        rkfDropScratch($scratch);
    }
});

it('migrates an empty scratch database and leaves every other database alone', function () {
    $scratch = rkfCreateScratch();

    try {
        rkfUseDatabase($scratch);

        $liveTables = rkfCountTables(rkfDotEnvDatabase());

        $testTables = rkfCountTables(rkfPinnedDatabase());

        expect($scratch)->toMatch('/^sijilna_rkf_scratch_[0-9a-f]{8}$/')
            ->and(rkfCountTables($scratch))->toBe(0)
            ->and(app(DatabaseManager::class)->destructiveMigrationProblem())->toBeNull();

        $response = app(DatabaseManager::class)->migration();

        expect($response->getStatusCode())->toBe(200)
            ->and($response->getData(true)['success'])->toBeTrue();

        $tables = rkfScratchServer()->prepare('SELECT table_name FROM information_schema.tables WHERE table_schema = ?');
        $tables->execute([$scratch]);

        $migrated = $tables->fetchAll(PDO::FETCH_COLUMN);

        $patches = (int) rkfScratchServer()->query("SELECT COUNT(*) FROM `{$scratch}`.`data_patches`")->fetchColumn();
        $warehouseAttributes = (int) rkfScratchServer()->query(
            "SELECT COUNT(*) FROM `{$scratch}`.`attributes` WHERE entity_type = 'warehouses'"
        )->fetchColumn();

        expect($migrated)->toContain('users')
            ->and($migrated)->toContain('leads')
            ->and($migrated)->toContain('migrations')
            ->and($migrated)->toContain('data_patches')
            ->and($patches)->toBeGreaterThanOrEqual(18)
            ->and($warehouseAttributes)->toBe(6)
            ->and(rkfCountTables(rkfDotEnvDatabase()))->toBe($liveTables)
            ->and(rkfCountTables(rkfPinnedDatabase()))->toBe($testTables);
    } finally {
        rkfUseDatabase(rkfPinnedDatabase());

        rkfDropScratch($scratch);
    }
});

it('surfaces the refusal on the installer endpoint instead of wiping the database', function () {
    $scratch = rkfCreateScratch();

    try {
        $server = rkfScratchServer();

        $server->exec("CREATE TABLE `{$scratch}`.`users` (id INT PRIMARY KEY, email VARCHAR(191))");
        $server->exec("INSERT INTO `{$scratch}`.`users` VALUES (1, 'admin@client.test')");

        rkfUseDatabase($scratch);

        app(DatabaseManager::class)->markInstallationInProgress();

        $before = rkfCountTables($scratch);

        expect($scratch)->toMatch('/^sijilna_rkf_scratch_[0-9a-f]{8}$/');

        $response = rkfPostRunMigration($this);

        $response->assertStatus(409)
            ->assertJsonPath('error', fn ($error) => is_string($error) && str_contains($error, $scratch));

        expect(rkfCountTables($scratch))->toBe($before)
            ->and((int) $server->query("SELECT COUNT(*) FROM `{$scratch}`.`users`")->fetchColumn())->toBe(1);
    } finally {
        rkfUseDatabase(rkfPinnedDatabase());

        app(DatabaseManager::class)->clearInstallationInProgress();

        rkfDropScratch($scratch);
    }
});
