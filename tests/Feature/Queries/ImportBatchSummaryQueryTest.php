<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\DataTransfer\Helpers\Import as ImportHelper;
use Webkul\DataTransfer\Models\Import;
use Webkul\DataTransfer\Models\ImportBatch;
use Webkul\DataTransfer\Queries\ImportBatchSummaryQuery;

uses(DatabaseTransactions::class);

function summaryQueryImport(): Import
{
    return Import::create([
        'state' => 'pending',
        'process_in_queue' => 0,
        'type' => 'leads',
        'action' => 'append',
        'validation_strategy' => 'skip-errors',
        'allowed_errors' => 0,
        'field_separator' => ',',
        'file_path' => 'imports/summary-query.csv',
    ]);
}

it('sums import batch summaries for the whole import and one state', function () {
    $import = summaryQueryImport();

    ImportBatch::create([
        'import_id' => $import->id,
        'state' => 'processed',
        'summary' => ['created' => 2, 'updated' => 1, 'deleted' => 0],
    ]);

    ImportBatch::create([
        'import_id' => $import->id,
        'state' => 'linked',
        'summary' => ['created' => 3, 'updated' => 0, 'deleted' => 1],
    ]);

    $query = app(ImportBatchSummaryQuery::class);

    $all = $query->summaryForImport($import->id);

    expect((int) $all['created'])->toBe(5)
        ->and((int) $all['updated'])->toBe(1)
        ->and((int) $all['deleted'])->toBe(1);

    $processed = $query->summaryForImportState($import->id, 'processed');

    expect((int) $processed['created'])->toBe(2)
        ->and((int) $processed['updated'])->toBe(1)
        ->and((int) $processed['deleted'])->toBe(0)
        ->and($query->summaryForImportState($import->id, 'indexed'))->toBeNull();
});

it('writes the summed batch summary when an import completes', function () {
    $import = summaryQueryImport();

    ImportBatch::create([
        'import_id' => $import->id,
        'state' => 'processed',
        'summary' => ['created' => 4, 'updated' => 2, 'deleted' => 0],
    ]);

    ImportBatch::create([
        'import_id' => $import->id,
        'state' => 'linked',
        'summary' => ['created' => 1, 'updated' => 0, 'deleted' => 3],
    ]);

    app(ImportHelper::class)->setImport($import)->completed();

    $import->refresh();

    expect($import->state)->toBe(ImportHelper::STATE_COMPLETED)
        ->and((int) $import->summary['created'])->toBe(5)
        ->and((int) $import->summary['updated'])->toBe(2)
        ->and((int) $import->summary['deleted'])->toBe(3)
        ->and($import->completed_at)->not->toBeNull();
});
