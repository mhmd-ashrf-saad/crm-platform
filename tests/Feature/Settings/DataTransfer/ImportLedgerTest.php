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
use Webkul\DataTransfer\Helpers\Importers\Persons\Importer as PersonsImporter;
use Webkul\DataTransfer\Helpers\Importers\Products\Importer as ProductsImporter;
use Webkul\DataTransfer\Jobs\Import\ImportBatch as ImportBatchJob;
use Webkul\DataTransfer\Models\Import;
use Webkul\Lead\Models\Lead;
use Webkul\Product\Models\Product;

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

it('does not re-insert leads when the same batch runs twice', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $leadSourceId = DB::table('lead_sources')->value('id');
    $leadTypeId = DB::table('lead_types')->value('id');

    $person = Person::create([
        'name' => 'Retry Lead Contact',
        'emails' => [['label' => 'work', 'value' => 'retry-lead-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $csv = <<<CSV
id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id
,Retry Lead One,From the spreadsheet,250,1,{$admin->id},{$person->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}
,Retry Lead Two,Also from the spreadsheet,300,1,{$admin->id},{$person->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}
CSV;

    $import = storeLedgerImport('leads', $csv);

    validateLedgerImport($import);
    startLedgerImport($import)->assertOk();

    $titles = ['Retry Lead One', 'Retry Lead Two'];

    expect(Lead::query()->whereIn('title', $titles)->count())->toBe(2);

    $afterFirstRun = ledgerRowsOf($import);

    expect($afterFirstRun)->toHaveCount(2);

    $batch = $import->fresh()->batches()->first();

    app(ImportHelper::class)
        ->setImport($import->fresh())
        ->start($batch);

    expect(Lead::query()->whereIn('title', $titles)->count())->toBe(2)
        ->and(ledgerRowsOf($import)->all())->toBe($afterFirstRun->all());
});

it('skips a lead row that already exists for the same contact', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $person = Person::create([
        'name' => 'Colliding Lead Contact',
        'emails' => [['label' => 'work', 'value' => 'colliding-lead-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $existing = Lead::create([
        'title' => 'Colliding Lead',
        'lead_value' => 100,
        'status' => 1,
        'user_id' => $admin->id,
        'person_id' => $person->id,
        'lead_source_id' => DB::table('lead_sources')->value('id'),
        'lead_type_id' => DB::table('lead_types')->value('id'),
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $stage->id,
    ]);

    $csv = <<<CSV
id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id
,Colliding Lead,Changed by the spreadsheet,999,1,{$admin->id},{$person->id},{$existing->lead_source_id},{$existing->lead_type_id},{$pipeline->id},{$stage->id}
CSV;

    $import = storeLedgerImport('leads', $csv);

    validateLedgerImport($import);

    expect($import->fresh()->invalid_rows_count)->toBe(1)
        ->and(collect($import->fresh()->errors)->contains(fn ($error) => str_contains($error, 'Colliding Lead')))->toBeTrue();

    startLedgerImport($import)->assertStatus(400);

    expect(Lead::query()->where('title', 'Colliding Lead')->count())->toBe(1)
        ->and((int) $existing->fresh()->lead_value)->toBe(100)
        ->and(ledgerRowsOf($import))->toHaveCount(0);
});

it('creates a lead whose title exists for a different contact', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $firstPerson = Person::create([
        'name' => 'First Title Contact',
        'emails' => [['label' => 'work', 'value' => 'first-title-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $secondPerson = Person::create([
        'name' => 'Second Title Contact',
        'emails' => [['label' => 'work', 'value' => 'second-title-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $existing = Lead::create([
        'title' => 'Shared Title Lead',
        'lead_value' => 100,
        'status' => 1,
        'user_id' => $admin->id,
        'person_id' => $firstPerson->id,
        'lead_source_id' => DB::table('lead_sources')->value('id'),
        'lead_type_id' => DB::table('lead_types')->value('id'),
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $stage->id,
    ]);

    $csv = <<<CSV
id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id
,Shared Title Lead,For the second contact,250,1,{$admin->id},{$secondPerson->id},{$existing->lead_source_id},{$existing->lead_type_id},{$pipeline->id},{$stage->id}
CSV;

    $import = storeLedgerImport('leads', $csv);

    validateLedgerImport($import);
    startLedgerImport($import)->assertOk();

    $created = Lead::query()->where('title', 'Shared Title Lead')->where('person_id', $secondPerson->id)->first();

    $rows = ledgerRowsOf($import);

    expect($import->fresh()->invalid_rows_count)->toBe(0)
        ->and(Lead::query()->where('title', 'Shared Title Lead')->count())->toBe(2)
        ->and($created)->not->toBeNull()
        ->and($rows->all())->toBe([[
            'entity_type' => 'leads',
            'entity_id' => (int) $created->id,
            'action' => 'create',
            'source_identifier' => 'Shared Title Lead',
        ]]);
});

it('creates two leads when one batch carries the same title for two different contacts', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $leadSourceId = DB::table('lead_sources')->value('id');
    $leadTypeId = DB::table('lead_types')->value('id');

    $note = webFormAttributeFor('leads', 'batch_note');

    $firstPerson = Person::create([
        'name' => 'Batch First Contact',
        'emails' => [['label' => 'work', 'value' => 'batch-first-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $secondPerson = Person::create([
        'name' => 'Batch Second Contact',
        'emails' => [['label' => 'work', 'value' => 'batch-second-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $csv = <<<CSV
id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id,batch_note
,Batch Shared Title,For the first contact,250,1,{$admin->id},{$firstPerson->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id},For the first contact
,Batch Shared Title,For the second contact,750,1,{$admin->id},{$secondPerson->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id},For the second contact
CSV;

    $import = storeLedgerImport('leads', $csv);

    validateLedgerImport($import);
    startLedgerImport($import)->assertOk();

    $first = Lead::query()->where('title', 'Batch Shared Title')->where('person_id', $firstPerson->id)->first();
    $second = Lead::query()->where('title', 'Batch Shared Title')->where('person_id', $secondPerson->id)->first();

    $notes = DB::table('attribute_values')
        ->where('attribute_id', $note->id)
        ->where('entity_type', 'leads')
        ->whereIn('entity_id', [$first?->id, $second?->id])
        ->pluck('text_value', 'entity_id');

    $rows = ledgerRowsOf($import);

    expect($import->fresh()->invalid_rows_count)->toBe(0)
        ->and(Lead::query()->where('title', 'Batch Shared Title')->count())->toBe(2)
        ->and($first)->not->toBeNull()
        ->and($second)->not->toBeNull()
        ->and($first->description)->toBe('For the first contact')
        ->and((int) $first->lead_value)->toBe(250)
        ->and($second->description)->toBe('For the second contact')
        ->and((int) $second->lead_value)->toBe(750)
        ->and($notes->get((int) $first->id))->toBe('For the first contact')
        ->and($notes->get((int) $second->id))->toBe('For the second contact')
        ->and($rows)->toHaveCount(2)
        ->and($rows->pluck('entity_id')->sort()->values()->all())->toBe([(int) $first->id, (int) $second->id])
        ->and($rows->pluck('source_identifier')->unique()->values()->all())->toBe(['Batch Shared Title']);
});

it('links each product to the lead of the contact it arrived with when titles match', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $leadSourceId = DB::table('lead_sources')->value('id');
    $leadTypeId = DB::table('lead_types')->value('id');

    $firstPerson = Person::create([
        'name' => 'Product First Contact',
        'emails' => [['label' => 'work', 'value' => 'product-first-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $secondPerson = Person::create([
        'name' => 'Product Second Contact',
        'emails' => [['label' => 'work', 'value' => 'product-second-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $firstProduct = Product::create(['name' => 'Batch Product One', 'sku' => 'batch-product-one', 'price' => 10]);
    $secondProduct = Product::create(['name' => 'Batch Product Two', 'sku' => 'batch-product-two', 'price' => 20]);

    $csv = <<<CSV
id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id,product
,Product Shared Title,For the first contact,250,1,{$admin->id},{$firstPerson->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id},"id={$firstProduct->id},price=10,quantity=2"
,Product Shared Title,For the second contact,750,1,{$admin->id},{$secondPerson->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id},"id={$secondProduct->id},price=20,quantity=3"
CSV;

    $import = storeLedgerImport('leads', $csv);

    validateLedgerImport($import);
    startLedgerImport($import)->assertOk();

    app(ImportHelper::class)
        ->setImport($import->fresh())
        ->link($import->fresh()->batches()->first());

    $first = Lead::query()->where('title', 'Product Shared Title')->where('person_id', $firstPerson->id)->first();
    $second = Lead::query()->where('title', 'Product Shared Title')->where('person_id', $secondPerson->id)->first();

    $links = DB::table('lead_products')
        ->whereIn('lead_id', [$first?->id, $second?->id])
        ->orderBy('lead_id')
        ->get()
        ->map(fn ($link) => [(int) $link->lead_id, (int) $link->product_id, (int) $link->quantity]);

    expect($first)->not->toBeNull()
        ->and($second)->not->toBeNull()
        ->and($links->all())->toBe([
            [(int) $first->id, (int) $firstProduct->id, 2],
            [(int) $second->id, (int) $secondProduct->id, 3],
        ]);
});

it('skips the second of two identical lead rows in one file', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $leadSourceId = DB::table('lead_sources')->value('id');
    $leadTypeId = DB::table('lead_types')->value('id');

    $person = Person::create([
        'name' => 'Twin Lead Contact',
        'emails' => [['label' => 'work', 'value' => 'twin-lead-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $row = ",Twin Lead,From the spreadsheet,250,1,{$admin->id},{$person->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}";

    $csv = "id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id\n{$row}\n{$row}";

    $import = storeLedgerImport('leads', $csv);

    validateLedgerImport($import);

    expect($import->fresh()->invalid_rows_count)->toBe(1);

    startLedgerImport($import)->assertOk();

    expect(Lead::query()->where('title', 'Twin Lead')->count())->toBe(1)
        ->and(ledgerRowsOf($import))->toHaveCount(1);
});

it('creates the valid twin when the first identical lead row fails an unrelated rule', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $leadSourceId = DB::table('lead_sources')->value('id');
    $leadTypeId = DB::table('lead_types')->value('id');

    $person = Person::create([
        'name' => 'Recovered Twin Contact',
        'emails' => [['label' => 'work', 'value' => 'recovered-twin-contact@example.test']],
        'user_id' => $admin->id,
    ]);

    $bogusUserId = (int) DB::table('users')->max('id') + 100000;

    $invalidRow = ",Recovered Twin Lead,From the spreadsheet,250,1,{$bogusUserId},{$person->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}";
    $validRow = ",Recovered Twin Lead,From the spreadsheet,250,1,{$admin->id},{$person->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}";

    $csv = "id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id\n{$invalidRow}\n{$validRow}";

    $import = storeLedgerImport('leads', $csv);

    validateLedgerImport($import);

    expect($import->fresh()->invalid_rows_count)->toBe(1)
        ->and(collect($import->fresh()->errors)->contains(fn ($error) => str_contains($error, 'Recovered Twin Lead')))->toBeFalse();

    startLedgerImport($import)->assertOk();

    $created = Lead::query()->where('title', 'Recovered Twin Lead')->where('person_id', $person->id)->first();

    expect(Lead::query()->where('title', 'Recovered Twin Lead')->count())->toBe(1)
        ->and($created)->not->toBeNull()
        ->and(ledgerRowsOf($import)->all())->toBe([[
            'entity_type' => 'leads',
            'entity_id' => (int) $created->id,
            'action' => 'create',
            'source_identifier' => 'Recovered Twin Lead',
        ]]);
});

it('records only the newly created person when an insert email is shared', function () {
    $admin = getDefaultAdmin();

    Person::create([
        'name' => 'Shared Existing Contact',
        'emails' => [
            ['label' => 'work', 'value' => 'shared-old-first@example.test'],
            ['label' => 'home', 'value' => 'shared-new@example.test'],
        ],
        'contact_numbers' => [['label' => 'work', 'value' => '5560901']],
        'user_id' => $admin->id,
    ]);

    $rows = [];

    app(PersonsImporter::class)->savePersons([
        'insert' => [
            'shared-new@example.test' => [
                'name' => 'Shared New Contact',
                'emails' => json_encode([['label' => 'work', 'value' => 'shared-new@example.test']]),
                'contact_numbers' => json_encode([['label' => 'work', 'value' => '5560902']]),
                'organization_id' => null,
                'job_title' => null,
                'user_id' => $admin->id,
                'unique_id' => "{$admin->id}||shared-new@example.test|5560902",
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ],
    ], $rows);

    $created = Person::query()->where('name', 'Shared New Contact')->first();

    expect($created)->not->toBeNull()
        ->and($rows)->toBe([[
            'entity_type' => 'persons',
            'entity_id' => (int) $created->id,
            'action' => 'create',
            'source_identifier' => 'shared-new@example.test',
        ]]);
});

it('records only the newly created product when an insert SKU is already held', function () {
    $existing = Product::create([
        'name' => 'Pre-existing Ledger Product',
        'sku' => 'LEDGER-EXISTING-9371',
        'description' => 'Already in the catalogue',
        'quantity' => 1,
        'price' => 10,
    ]);

    $importer = app(LedgerProbeProductsImporter::class);

    $importer->saveProducts([
        'insert' => [
            'LEDGER-NEW-9371' => [
                'sku' => 'LEDGER-NEW-9371',
                'name' => 'Created Ledger Product',
                'description' => 'From the spreadsheet',
                'quantity' => 2,
                'price' => 20,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ],
    ]);

    $created = Product::query()->where('sku', 'LEDGER-NEW-9371')->first();

    $importer->loadUnloadedSKUs(['LEDGER-EXISTING-9371']);

    $rows = $importer->ledgerRowsForProducts([
        'insert' => [
            'LEDGER-EXISTING-9371' => [],
            'LEDGER-NEW-9371' => [],
        ],
    ]);

    expect($created)->not->toBeNull()
        ->and($rows)->toBe([[
            'entity_type' => 'products',
            'entity_id' => (int) $created->id,
            'action' => 'create',
            'source_identifier' => 'LEDGER-NEW-9371',
        ]]);
});

it('records a product create and update from one import file', function () {
    $existing = Product::create([
        'name' => 'Existing Imported Product',
        'sku' => 'LEDGER-UPDATE-9371',
        'description' => 'Before the spreadsheet',
        'quantity' => 3,
        'price' => 30,
    ]);

    $csv = <<<'CSV'
sku,name,description,quantity,price
LEDGER-UPDATE-9371,Renamed Imported Product,After the spreadsheet,4,40
LEDGER-CREATE-9371,Fresh Imported Product,From the spreadsheet,5,50
CSV;

    $import = storeLedgerImport('products', $csv);

    validateLedgerImport($import);
    startLedgerImport($import)->assertOk();

    $created = Product::query()->where('sku', 'LEDGER-CREATE-9371')->first();

    $rows = ledgerRowsOf($import)->sortBy('source_identifier')->values();

    expect($created)->not->toBeNull()
        ->and($existing->fresh()->name)->toBe('Renamed Imported Product')
        ->and($rows->all())->toBe([
            [
                'entity_type' => 'products',
                'entity_id' => (int) $created->id,
                'action' => 'create',
                'source_identifier' => 'LEDGER-CREATE-9371',
            ],
            [
                'entity_type' => 'products',
                'entity_id' => (int) $existing->id,
                'action' => 'update',
                'source_identifier' => 'LEDGER-UPDATE-9371',
            ],
        ]);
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

class LedgerProbeProductsImporter extends ProductsImporter
{
    public function ledgerRowsForProducts(array $products): array
    {
        return $this->productLedgerRows($products);
    }
}

class ThrowingLedgerLeadsImporter extends LeadsImporter
{
    protected function recordLedger(ImportBatchContract $batch, array $rows): void
    {
        parent::recordLedger($batch, $rows);

        throw new RuntimeException('ledger unavailable');
    }
}
