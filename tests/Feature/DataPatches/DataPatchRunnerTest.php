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

it('keeps package migrations free of data writes', function () {
    $files = glob(base_path('packages/Webkul/*/src/Database/Migrations/*.php'));

    expect($files)->not->toBeEmpty();

    $pattern = '/\bDB::(?:table|insert|update|delete|unprepared)\s*\('
        .'|->(?:insert|insertGetId|update|updateOrInsert|delete|truncate)\s*\('
        .'|::(?:updateOrCreate|firstOrCreate)\s*\(/';

    $offenders = [];

    foreach ($files as $file) {
        if (preg_match($pattern, (string) file_get_contents($file)) === 1) {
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

it('wires the data patches command into install, test and deploy paths', function () {
    $paths = [
        'deploy/docker/entrypoint.sh',
        'packages/Webkul/Installer/src/Console/Commands/Installer.php',
        'packages/Webkul/Installer/src/Helpers/DatabaseManager.php',
        'Makefile',
        'scripts/prepare-test-db.sh',
        'tests/TestCase.php',
    ];

    foreach ($paths as $path) {
        expect((string) file_get_contents(base_path($path)))->toContain('sijilna:data-patches');
    }

    $deploy = (string) file_get_contents(base_path('deploy/deploy.sh'));

    expect($deploy)->toContain('data_patches_changed()')
        ->and($deploy)->toContain('data_patches_changed "$PREV_REF" "$TARGET"')
        ->and($deploy)->toContain('*src/DataPatches/*.php');
});
