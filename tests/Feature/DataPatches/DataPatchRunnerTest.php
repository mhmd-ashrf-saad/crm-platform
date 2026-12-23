<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Webkul\Core\DataPatch\DataPatch;
use Webkul\Core\DataPatch\DataPatchRegistry;
use Webkul\Core\DataPatch\DataPatchRunner;

uses(DatabaseTransactions::class);

class CountingTestDataPatch implements DataPatch
{
    public static int $applications = 0;

    public function key(): string
    {
        return 'test.counting-data-patch';
    }

    public function apply(): void
    {
        self::$applications++;
    }
}

function dataPatchAssertStaticWiring(string $path, array $steps): void
{
    $source = (string) file_get_contents(base_path($path));
    $offset = 0;

    foreach ($steps as $step) {
        $position = strpos($source, $step, $offset);

        expect($position)->not->toBeFalse("{$path} is missing ordered step: {$step}");

        $offset = $position + strlen($step);
    }
}

it('keeps package migrations free of data writes', function () {
    $files = glob(base_path('packages/Webkul/*/src/Database/Migrations/*.php'));

    expect($files)->not->toBeEmpty();

    $writePattern = '/\bDB::(?:table|insert|update|delete|unprepared)\s*\('
        .'|->(?:insert|insertGetId|update|updateOrInsert|upsert|delete|truncate)\s*\('
        .'|::(?:updateOrCreate|firstOrCreate|upsert)\s*\(/';

    $allowedStatementKeywords = ['SET', 'ALTER', 'CREATE', 'DROP', 'RENAME'];

    $offenders = [];

    foreach ($files as $file) {
        $contents = (string) file_get_contents($file);
        $offender = preg_match($writePattern, $contents) === 1;

        if (! $offender && preg_match_all('/\bDB::statement\s*\(\s*[\'"]\s*([A-Za-z]+)/', $contents, $matches) > 0) {
            foreach ($matches[1] as $keyword) {
                if (! in_array(strtoupper($keyword), $allowedStatementKeywords, true)) {
                    $offender = true;
                    break;
                }
            }
        }

        if ($offender) {
            $offenders[] = str_replace(base_path().'/', '', $file);
        }
    }

    expect($offenders)->toBe([]);
});

it('registers each data patch once under a unique key', function () {
    $registered = app(DataPatchRegistry::class)->all();
    $keys = array_map(fn (string $class) => app($class)->key(), $registered);

    expect(count($registered))->toBeGreaterThanOrEqual(18)
        ->and(array_unique($keys))->toHaveCount(count($keys));
});

it('applies an unrecorded patch once and re-runs it only with force', function () {
    CountingTestDataPatch::$applications = 0;

    $registry = new DataPatchRegistry;
    $registry->register(CountingTestDataPatch::class);

    app()->instance(DataPatchRegistry::class, $registry);
    app()->forgetInstance(DataPatchRunner::class);

    expect(Artisan::call('sijilna:data-patches'))->toBe(0)
        ->and(CountingTestDataPatch::$applications)->toBe(1)
        ->and(DB::table(DataPatchRunner::TABLE)->where('patch', (new CountingTestDataPatch)->key())->count())->toBe(1);

    expect(Artisan::call('sijilna:data-patches'))->toBe(0)
        ->and(CountingTestDataPatch::$applications)->toBe(1);

    expect(Artisan::call('sijilna:data-patches', ['--force' => true]))->toBe(0)
        ->and(CountingTestDataPatch::$applications)->toBe(2)
        ->and(DB::table(DataPatchRunner::TABLE)->where('patch', (new CountingTestDataPatch)->key())->count())->toBe(1);
});

it('statically wires migrations before data patches before seeders on every provisioning path', function () {
    dataPatchAssertStaticWiring('Makefile', [
        'php artisan migrate --force',
        'php artisan sijilna:data-patches',
        'php artisan db:seed --force',
    ]);

    dataPatchAssertStaticWiring('scripts/prepare-test-db.sh', [
        'php artisan migrate --force',
        'php artisan sijilna:data-patches',
        'php artisan db:seed --force',
    ]);

    dataPatchAssertStaticWiring('tests/TestCase.php', [
        "Artisan::call('sijilna:data-patches')",
        "Artisan::call('db:seed'",
    ]);

    dataPatchAssertStaticWiring('deploy/docker/entrypoint.sh', [
        'run_artisan migrate --force',
        'run_artisan sijilna:data-patches',
        'run_artisan sijilna:install',
    ]);

    dataPatchAssertStaticWiring('packages/Webkul/Installer/src/Console/Commands/Installer.php', [
        '$this->call(\'migrate:fresh\')',
        '$this->call(\'sijilna:data-patches\')',
        'SijilnaDatabaseSeeder::class',
    ]);

    dataPatchAssertStaticWiring('packages/Webkul/Installer/src/Helpers/DatabaseManager.php', [
        "Artisan::call('migrate:fresh')",
        "Artisan::call('sijilna:data-patches')",
        'SijilnaDatabaseSeeder::class',
    ]);
});
