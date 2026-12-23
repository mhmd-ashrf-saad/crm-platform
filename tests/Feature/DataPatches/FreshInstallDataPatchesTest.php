<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatchRegistry;

function freshDataPatchScratchName(): string
{
    return 'sijilna_data_patches_'.bin2hex(random_bytes(5));
}

it('builds fresh install data through patches before seeders and keeps forced runs idempotent', function () {
    $previousDefault = config('database.default');
    $baseConfig = config('database.connections.'.$previousDefault);
    $scratchName = freshDataPatchScratchName();

    expect($scratchName)->toMatch('/\Asijilna_data_patches_[0-9a-f]{10}\z/')
        ->and($scratchName)->not->toBe($baseConfig['database']);

    $serverConnection = 'data_patch_server_test';
    $scratchConnection = 'data_patch_scratch_test';

    config(['database.connections.'.$serverConnection => array_merge(
        $baseConfig,
        ['name' => $serverConnection, 'database' => '']
    )]);

    config(['database.connections.'.$scratchConnection => array_merge(
        $baseConfig,
        ['name' => $scratchConnection, 'database' => $scratchName]
    )]);

    DB::connection($serverConnection)->statement(
        "CREATE DATABASE `{$scratchName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );

    try {
        config(['database.default' => $scratchConnection]);
        DB::purge($scratchConnection);
        DB::reconnect($scratchConnection);

        expect(Artisan::call('migrate', ['--force' => true]))->toBe(0)
            ->and(Schema::hasTable('data_patches'))->toBeTrue()
            ->and(DB::table('data_patches')->count())->toBe(0)
            ->and(DB::table('attributes')->count())->toBe(0);

        expect(Artisan::call('sijilna:data-patches'))->toBe(0);

        $patchCount = count(app(DataPatchRegistry::class)->all());
        $attributeCount = DB::table('attributes')->count();

        expect($patchCount)->toBeGreaterThanOrEqual(18)
            ->and(DB::table('data_patches')->count())->toBe($patchCount)
            ->and($attributeCount)->toBe(12)
            ->and(DB::table('attributes')->where('entity_type', 'leads')->where('code', 'expected_close_date')->count())->toBe(1)
            ->and(DB::table('attributes')->where('entity_type', 'warehouses')->count())->toBe(6)
            ->and(DB::table('attributes')->where('entity_type', 'organizations')->where('code', 'user_id')->count())->toBe(1)
            ->and(DB::table('attributes')->where('entity_type', 'persons')->where('code', 'job_title')->count())->toBe(1)
            ->and(DB::table('attributes')->where('entity_type', 'persons')->where('code', 'user_id')->count())->toBe(1)
            ->and(DB::table('attributes')->where('entity_type', 'leads')->whereIn('code', ['lead_pipeline_id', 'lead_pipeline_stage_id'])->count())->toBe(2);

        expect(Artisan::call('sijilna:data-patches'))->toBe(0)
            ->and(DB::table('data_patches')->count())->toBe($patchCount)
            ->and(DB::table('attributes')->count())->toBe($attributeCount);

        expect(Artisan::call('sijilna:data-patches', ['--force' => true]))->toBe(0)
            ->and(DB::table('data_patches')->count())->toBe($patchCount)
            ->and(DB::table('attributes')->count())->toBe($attributeCount);

        expect(Artisan::call('db:seed', ['--force' => true]))->toBe(0);

        $seededRows = [
            'attributes' => DB::table('attributes')->count(),
            'country_states' => DB::table('country_states')->count(),
            'lead_pipeline_stages' => DB::table('lead_pipeline_stages')->count(),
            'roles' => DB::table('roles')->count(),
        ];

        expect(DB::table('data_patches')->count())->toBe($patchCount)
            ->and(DB::table('attributes')->where('entity_type', 'leads')->where('code', 'expected_close_date')->count())->toBe(1)
            ->and(DB::table('attributes')->where('entity_type', 'warehouses')->count())->toBe(6)
            ->and(DB::table('attributes')->where('entity_type', 'organizations')->where('code', 'user_id')->count())->toBe(1)
            ->and(DB::table('attributes')->where('entity_type', 'persons')->where('code', 'job_title')->count())->toBe(1)
            ->and(DB::table('attributes')->where('entity_type', 'persons')->where('code', 'user_id')->count())->toBe(1)
            ->and(DB::table('attributes')->where('entity_type', 'leads')->whereIn('code', ['lead_pipeline_id', 'lead_pipeline_stage_id'])->count())->toBe(2)
            ->and($seededRows['country_states'])->toBeGreaterThan(0)
            ->and($seededRows['lead_pipeline_stages'])->toBe(6)
            ->and($seededRows['roles'])->toBeGreaterThanOrEqual(2);

        expect(Artisan::call('sijilna:data-patches', ['--force' => true]))->toBe(0)
            ->and(DB::table('attributes')->count())->toBe($seededRows['attributes'])
            ->and(DB::table('country_states')->count())->toBe($seededRows['country_states'])
            ->and(DB::table('lead_pipeline_stages')->count())->toBe($seededRows['lead_pipeline_stages'])
            ->and(DB::table('roles')->count())->toBe($seededRows['roles']);

        foreach (DB::table('roles')->where('permission_type', 'custom')->get() as $role) {
            $permissions = json_decode((string) $role->permissions, true);

            expect($permissions)->toBeArray()
                ->and(array_unique($permissions))->toHaveCount(count($permissions));
        }
    } finally {
        config(['database.default' => $previousDefault]);
        DB::purge($scratchConnection);

        if (preg_match('/\Asijilna_data_patches_[0-9a-f]{10}\z/', $scratchName) === 1) {
            try {
                DB::connection($serverConnection)->statement("DROP DATABASE IF EXISTS `{$scratchName}`");
            } catch (Throwable) {
            }
        }

        DB::purge($serverConnection);
        DB::purge($previousDefault);
        DB::reconnect($previousDefault);
    }
});
