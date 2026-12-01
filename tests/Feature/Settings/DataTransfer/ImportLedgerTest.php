<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Webkul\Contact\Models\Person;
use Webkul\DataTransfer\Contracts\ImportBatch as ImportBatchContract;
use Webkul\DataTransfer\Helpers\Import as ImportHelper;
use Webkul\DataTransfer\Helpers\Importers\Leads\Importer as LeadsImporter;
use Webkul\DataTransfer\Jobs\Import\ImportBatch as ImportBatchJob;
use Webkul\DataTransfer\Models\Import;
use Webkul\Lead\Models\Lead;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config([
        'filesystems.disks.public.root' => storage_path('framework/testing/data-transfer-ledger-'.Str::random(8)),
        'filesystems.disks.public.driver' => 'local',
    ]);

    Storage::forgetDisk('public');
});

afterEach(function () {
    File::deleteDirectory(config('filesystems.disks.public.root'));
});

function storeLedgerImport(string $type, string $csv, string $action = 'append'): Import
{
    $path = 'imports/'.Str::random(8).'.csv';

    Storage::disk('public')->put($path, $csv);

    return Import::create([
        'state' => 'pending',
        'process_in_queue' => 0,
        'type' => $type,
        'action' => $action,
        'validation_strategy' => 'skip-errors',
        'allowed_errors' => 0,
        'field_separator' => ',',
        'file_path' => $path,
    ]);
}

function validateLedgerImport(Import $import): void
{
    test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk();
}

function startLedgerImport(Import $import): TestResponse
{
    return test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.start', $import->id));
}

/** The ledger rows this import wrote, oldest first, with ids as integers. */
function ledgerRowsOf(Import $import)
{
    return DB::table('import_ledger')
        ->where('import_id', $import->id)
        ->orderBy('id')
        ->get()
        ->map(fn ($row) => [
            'entity_type' => $row->entity_type,
            'entity_id' => (int) $row->entity_id,
            'action' => $row->action,
            'source_identifier' => $row->source_identifier,
        ]);
}

it('records one ledger entry per created lead', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $leadSourceId = DB::table('lead_sources')->value('id');
    $leadTypeId = DB::table('lead_types')->value('id');

    $person = Person::create([
        'name' => 'Ledger Lead Contact',
        'emails' => [['label' => 'work', 'value' => 'ledger-lead-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $csv = <<<CSV
id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id
,First Ledger Lead,From the spreadsheet,250,1,{$admin->id},{$person->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}
,Second Ledger Lead,Also from the spreadsheet,300,1,{$admin->id},{$person->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}
CSV;

    $import = storeLedgerImport('leads', $csv);

    validateLedgerImport($import);
    startLedgerImport($import)->assertOk();

    $created = Lead::query()
        ->whereIn('title', ['First Ledger Lead', 'Second Ledger Lead'])
        ->orderBy('id')
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->all();

    $rows = ledgerRowsOf($import);

    expect($created)->toHaveCount(2)
        ->and($rows->pluck('action')->unique()->values()->all())->toBe(['create'])
        ->and($rows->pluck('entity_type')->unique()->values()->all())->toBe(['leads'])
        ->and($rows->pluck('source_identifier')->sort()->values()->all())->toBe(['First Ledger Lead', 'Second Ledger Lead'])
        ->and($rows->pluck('entity_id')->sort()->values()->all())->toBe($created);
});

it('records an update against the existing person id', function () {
    $admin = getDefaultAdmin();

    $person = Person::create([
        'name' => 'Existing Ledger Contact',
        'emails' => [['label' => 'work', 'value' => 'existing-ledger@example.test']],
        'contact_numbers' => [['label' => 'work', 'value' => '5560001']],
        'job_title' => 'Buyer',
        'user_id' => $admin->id,
    ]);

    $csv = <<<CSV
name,emails,contact_numbers,organization_id,job_title,user_id
Existing Ledger Contact,"[{""label"": ""work"", ""value"": ""existing-ledger@example.test""}]","[{""label"": ""work"", ""value"": ""5560001""}]",,Head of Sales,{$admin->id}
CSV;

    $import = storeLedgerImport('persons', $csv);

    validateLedgerImport($import);
    startLedgerImport($import)->assertOk();

    $rows = ledgerRowsOf($import);

    expect($rows->all())->toBe([[
        'entity_type' => 'persons',
        'entity_id' => (int) $person->id,
        'action' => 'update',
        'source_identifier' => 'existing-ledger@example.test',
    ]])
        ->and(Person::query()->whereKey($person->id)->value('job_title'))->toBe('Head of Sales');
});

it("records a delete import's ids", function () {
    $admin = getDefaultAdmin();

    $first = Person::create([
        'name' => 'Deleted Ledger One',
        'emails' => [['label' => 'work', 'value' => 'deleted-ledger-one@example.test']],
        'contact_numbers' => [['label' => 'work', 'value' => '5560101']],
        'user_id' => $admin->id,
    ]);

    $second = Person::create([
        'name' => 'Deleted Ledger Two',
        'emails' => [['label' => 'work', 'value' => 'deleted-ledger-two@example.test']],
        'contact_numbers' => [['label' => 'work', 'value' => '5560102']],
        'user_id' => $admin->id,
    ]);

    $csv = <<<CSV
name,emails,contact_numbers,organization_id,user_id
Deleted Ledger One,"[{""label"": ""work"", ""value"": ""deleted-ledger-one@example.test""}]","[{""label"": ""work"", ""value"": ""5560101""}]",,{$admin->id}
Deleted Ledger Two,"[{""label"": ""work"", ""value"": ""deleted-ledger-two@example.test""}]","[{""label"": ""work"", ""value"": ""5560102""}]",,{$admin->id}
CSV;

    $import = storeLedgerImport('persons', $csv, 'delete');

    validateLedgerImport($import);
    startLedgerImport($import)->assertOk();

    $rows = ledgerRowsOf($import);

    expect($rows->pluck('action')->unique()->values()->all())->toBe(['delete'])
        ->and($rows->pluck('entity_type')->unique()->values()->all())->toBe(['persons'])
        ->and($rows->pluck('entity_id')->sort()->values()->all())->toBe([
            (int) $first->id,
            (int) $second->id,
        ])
        ->and(Person::query()->whereKey($first->id)->exists())->toBeFalse()
        ->and(Person::query()->whereKey($second->id)->exists())->toBeFalse();
});

it('records nothing for a skipped row', function () {
    $admin = getDefaultAdmin();

    $csv = <<<CSV
name,emails,contact_numbers,organization_id,user_id
Kept Ledger Contact,"[{""label"": ""work"", ""value"": ""kept-ledger@example.test""}]","[{""label"": ""work"", ""value"": ""5560201""}]",,{$admin->id}
Skipped Ledger Contact,"[{""label"": ""work"", ""value"": ""not-an-email""}]","[{""label"": ""work"", ""value"": ""5560202""}]",,{$admin->id}
CSV;

    $import = storeLedgerImport('persons', $csv);

    validateLedgerImport($import);

    expect($import->fresh()->invalid_rows_count)->toBe(1);

    startLedgerImport($import)->assertOk();

    $rows = ledgerRowsOf($import);

    expect($rows->pluck('source_identifier')->values()->all())->toBe(['kept-ledger@example.test'])
        ->and($rows->pluck('action')->values()->all())->toBe(['create']);
});

it('does not duplicate ledger rows when the same batch runs twice', function () {
    $admin = getDefaultAdmin();

    Person::create([
        'name' => 'Retried Ledger Contact',
        'emails' => [['label' => 'work', 'value' => 'retried-ledger@example.test']],
        'contact_numbers' => [['label' => 'work', 'value' => '5560301']],
        'job_title' => 'Buyer',
        'user_id' => $admin->id,
    ]);

    $csv = <<<CSV
name,emails,contact_numbers,organization_id,job_title,user_id
Retried Ledger Contact,"[{""label"": ""work"", ""value"": ""retried-ledger@example.test""}]","[{""label"": ""work"", ""value"": ""5560301""}]",,Head of Sales,{$admin->id}
CSV;

    $import = storeLedgerImport('persons', $csv);

    validateLedgerImport($import);
    startLedgerImport($import)->assertOk();

    $afterFirstRun = ledgerRowsOf($import);

    expect($afterFirstRun)->toHaveCount(1);

    $batch = $import->fresh()->batches()->first();

    app(ImportHelper::class)
        ->setImport($import->fresh())
        ->start($batch);

    expect(ledgerRowsOf($import)->all())->toBe($afterFirstRun->all());
});

it('rolls the entity write back when the ledger write fails in the queued batch job', function () {
    $import = ledgerRollbackImport();

    app()->bind(LeadsImporter::class, ThrowingLedgerLeadsImporter::class);

    $batch = $import->fresh()->batches()->first();

    expect(fn () => (new ImportBatchJob($batch))->handle())->toThrow(RuntimeException::class);

    expect(Lead::query()->where('title', 'Rollback Lead')->exists())->toBeFalse()
        ->and(ledgerRowsOf($import))->toHaveCount(0)
        ->and($batch->fresh()->state)->toBe('pending');
});

it('rolls the entity write back when the ledger write fails in the synchronous path', function () {
    $import = ledgerRollbackImport();

    app()->bind(LeadsImporter::class, ThrowingLedgerLeadsImporter::class);

    startLedgerImport($import)->assertStatus(400);

    $batch = $import->fresh()->batches()->first();

    expect(Lead::query()->where('title', 'Rollback Lead')->exists())->toBeFalse()
        ->and(ledgerRowsOf($import))->toHaveCount(0)
        ->and($batch->state)->toBe('pending');
});

function ledgerRollbackImport(): Import
{
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $leadSourceId = DB::table('lead_sources')->value('id');
    $leadTypeId = DB::table('lead_types')->value('id');

    $person = Person::create([
        'name' => 'Rollback Lead Contact',
        'emails' => [['label' => 'work', 'value' => 'rollback-lead-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $csv = <<<CSV
id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id
,Rollback Lead,Its ledger write blows up,250,1,{$admin->id},{$person->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}
CSV;

    $import = storeLedgerImport('leads', $csv);

    validateLedgerImport($import);

    return $import;
}

class ThrowingLedgerLeadsImporter extends LeadsImporter
{
    protected function recordLedger(ImportBatchContract $batch, array $rows): void
    {
        parent::recordLedger($batch, $rows);

        throw new RuntimeException('ledger unavailable');
    }
}
