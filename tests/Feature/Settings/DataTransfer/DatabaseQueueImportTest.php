<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\DataTransfer\Models\Import;
use Webkul\Product\Models\Product;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config([
        'filesystems.disks.public.root' => storage_path('framework/testing/data-transfer-queue-'.Str::random(8)),
        'filesystems.disks.public.driver' => 'local',
    ]);

    Storage::forgetDisk('public');
});

afterEach(function () {
    File::deleteDirectory(config('filesystems.disks.public.root'));
});

function queueImportProduct(bool $processInQueue): array
{
    $sku = 'QUEUE-IMPORT-'.Str::upper(Str::random(8));
    $path = 'imports/'.Str::random(8).'.csv';

    Storage::disk('public')->put($path, "sku,name,description,quantity,price\n{$sku},Queue Product,From the queue test,2,20\n");

    $import = Import::create([
        'state' => 'pending',
        'process_in_queue' => $processInQueue ? 1 : 0,
        'type' => 'products',
        'action' => 'append',
        'validation_strategy' => 'skip-errors',
        'allowed_errors' => 0,
        'field_separator' => ',',
        'file_path' => $path,
    ]);

    return [$import, $sku];
}

function validateQueueImportProduct(Import $import): void
{
    test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk();
}

function startQueueImportProduct(Import $import)
{
    return test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.start', $import->id));
}

it('refuses a queued import while the queue driver is sync and dispatches nothing', function () {
    config(['queue.default' => 'sync']);

    [$import, $sku] = queueImportProduct(true);
    validateQueueImportProduct($import);

    $jobsBefore = DB::table('jobs')->count();

    startQueueImportProduct($import)
        ->assertStatus(400)
        ->assertJsonPath('message', trans('admin::app.settings.data-transfer.imports.setup-queue-error'));

    expect(DB::table('jobs')->count())->toBe($jobsBefore)
        ->and($import->fresh()->state)->toBe('validated')
        ->and(Product::query()->where('sku', $sku)->exists())->toBeFalse();
});

it('queues a validated import on the database driver and the worker completes it', function () {
    config(['queue.default' => 'database']);

    [$import, $sku] = queueImportProduct(true);
    validateQueueImportProduct($import);

    $jobsBefore = DB::table('jobs')->count();

    startQueueImportProduct($import)->assertOk();

    expect($import->fresh()->state)->toBe('processing')
        ->and(DB::table('jobs')->count())->toBeGreaterThan($jobsBefore)
        ->and(Product::query()->where('sku', $sku)->exists())->toBeFalse();

    $exitCode = Artisan::call('queue:work', [
        'connection' => 'database',
        '--stop-when-empty' => true,
        '--sleep' => 0,
        '--tries' => 1,
        // In-process worker shares Pest's accumulated memory, which can exceed the 128 MB default.
        '--memory' => 1024,
    ]);

    expect($exitCode)->toBe(0)
        ->and(Product::query()->where('sku', $sku)->exists())->toBeTrue()
        ->and($import->fresh()->state)->toBe('completed')
        ->and(DB::table('jobs')->count())->toBe($jobsBefore)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});

it('runs a non-queued import inline even when the database queue is configured', function () {
    config(['queue.default' => 'database']);

    [$import, $sku] = queueImportProduct(false);
    validateQueueImportProduct($import);

    $jobsBefore = DB::table('jobs')->count();

    startQueueImportProduct($import)->assertOk();

    expect(Product::query()->where('sku', $sku)->exists())->toBeTrue()
        ->and(DB::table('jobs')->count())->toBe($jobsBefore)
        ->and($import->fresh()->state)->not->toBe('pending');
});
