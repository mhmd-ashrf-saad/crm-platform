<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Contact\Models\Person;
use Webkul\DataTransfer\Models\Import;
use Webkul\Lead\Models\Lead;

uses(DatabaseTransactions::class);

// Each test snapshots whole entity tables around the dry run: a run that writes one row is a bug.
beforeEach(function () {
    config([
        'filesystems.disks.public.root' => storage_path('framework/testing/data-transfer-dry-run-'.Str::random(8)),
        'filesystems.disks.public.driver' => 'local',
    ]);

    Storage::forgetDisk('public');
});

afterEach(function () {
    File::deleteDirectory(config('filesystems.disks.public.root'));
});

function storeDryRunImport(string $type, string $csv, string $action = 'append'): Import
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

function entityTableSnapshot(array $tables = ['leads', 'persons', 'products', 'attribute_values']): array
{
    $snapshot = [];

    foreach ($tables as $table) {
        $snapshot[$table] = DB::table($table)->orderBy('id')->get()->toJson();
    }

    return $snapshot;
}

function validateDryRunImport(Import $import): array
{
    return test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->json();
}

it('reports the person rows it would create, update and skip, writing nothing', function () {
    $admin = getDefaultAdmin();

    $existing = Person::create([
        'name' => 'Existing Contact',
        'emails' => [['label' => 'work', 'value' => 'existing@example.test']],
        'contact_numbers' => [['label' => 'work', 'value' => '5550001']],
        'job_title' => 'Buyer',
        'user_id' => $admin->id,
    ]);

    // A parallel process gets its own database migrated but not seeded, so no user has id 1.
    $csv = <<<CSV
name,emails,contact_numbers,organization_id,job_title,user_id
Existing Contact,"[{""label"": ""work"", ""value"": ""existing@example.test""}]","[{""label"": ""work"", ""value"": ""5550001""}]",,Head of Sales,{$admin->id}
New One,"[{""label"": ""work"", ""value"": ""new-one@example.test""}]","[{""label"": ""work"", ""value"": ""5550002""}]",,Buyer,{$admin->id}
New Two,"[{""label"": ""work"", ""value"": ""new-two@example.test""}]","[{""label"": ""work"", ""value"": ""5550003""}]",,Buyer,{$admin->id}
Broken Email,"[{""label"": ""work"", ""value"": ""not-an-email""}]","[{""label"": ""work"", ""value"": ""5550004""}]",,Buyer,{$admin->id}
New One Again,"[{""label"": ""work"", ""value"": ""new-one@example.test""}]","[{""label"": ""work"", ""value"": ""5550005""}]",,Buyer,{$admin->id}
CSV;

    $import = storeDryRunImport('persons', $csv);

    validateDryRunImport($import);

    $before = entityTableSnapshot();

    $response = test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.dry_run', $import->id))
        ->assertOk()
        ->assertJsonPath('summary.created', 2)
        ->assertJsonPath('summary.updated', 1)
        ->assertJsonPath('summary.skipped', 2);

    expect(entityTableSnapshot())->toBe($before);

    $stored = $import->fresh();

    expect($stored->dry_run_summary)->toMatchArray([
        'created' => 2,
        'updated' => 1,
        'deleted' => 0,
        'skipped' => 2,
    ])->and($stored->dry_run_at)->not->toBeNull()
        ->and($stored->summary)->toBeNull()
        ->and($stored->state)->toBe('validated');

    expect($response->json('summary'))->toMatchArray($stored->dry_run_summary);

    expect(Person::query()->where('id', $existing->id)->value('job_title'))->toBe('Buyer');
});

it('reports the lead rows it would create and update, writing nothing', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();

    $existing = Lead::create([
        'title' => 'Stored Lead',
        'lead_value' => 100,
        'status' => 1,
        'user_id' => getDefaultAdmin()->id,
        'person_id' => Person::create([
            'name' => 'Lead Contact',
            'emails' => [['label' => 'work', 'value' => 'lead-contact@example.test']],
            'user_id' => getDefaultAdmin()->id,
        ])->id,
        'lead_source_id' => DB::table('lead_sources')->value('id'),
        'lead_type_id' => DB::table('lead_types')->value('id'),
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $stage->id,
    ]);

    $csv = <<<CSV
id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id
{$existing->id},Stored Lead,Updated by import,100,1,{$existing->user_id},{$existing->person_id},{$existing->lead_source_id},{$existing->lead_type_id},{$pipeline->id},{$stage->id}
,Brand New Lead,From the spreadsheet,250,1,{$existing->user_id},{$existing->person_id},{$existing->lead_source_id},{$existing->lead_type_id},{$pipeline->id},{$stage->id}
,Orphan Lead,No such person,250,1,{$existing->user_id},999999,{$existing->lead_source_id},{$existing->lead_type_id},{$pipeline->id},{$stage->id}
CSV;

    $import = storeDryRunImport('leads', $csv);

    validateDryRunImport($import);

    $before = entityTableSnapshot();

    test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.dry_run', $import->id))
        ->assertOk()
        ->assertJsonPath('summary.created', 1)
        ->assertJsonPath('summary.updated', 1)
        ->assertJsonPath('summary.skipped', 1);

    expect(entityTableSnapshot())->toBe($before);
});

it('does not count a lead that already exists for the same contact as created', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $person = Person::create([
        'name' => 'Dry Run Collision Contact',
        'emails' => [['label' => 'work', 'value' => 'dry-run-collision@example.test']],
        'user_id' => $admin->id,
    ]);

    Lead::create([
        'title' => 'Existing Dry Run Lead',
        'lead_value' => 100,
        'status' => 1,
        'user_id' => $admin->id,
        'person_id' => $person->id,
        'lead_source_id' => DB::table('lead_sources')->value('id'),
        'lead_type_id' => DB::table('lead_types')->value('id'),
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $stage->id,
    ]);

    $leadSourceId = DB::table('lead_sources')->value('id');
    $leadTypeId = DB::table('lead_types')->value('id');

    $csv = <<<CSV
id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id
,Existing Dry Run Lead,Already stored,999,1,{$admin->id},{$person->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}
,Brand New Dry Run Lead,From the spreadsheet,250,1,{$admin->id},{$person->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}
CSV;

    $import = storeDryRunImport('leads', $csv);

    validateDryRunImport($import);

    $before = entityTableSnapshot();

    test()
        ->actingAs($admin, 'user')
        ->get(route('admin.settings.data_transfer.imports.dry_run', $import->id))
        ->assertOk()
        ->assertJsonPath('summary.created', 1)
        ->assertJsonPath('summary.updated', 0)
        ->assertJsonPath('summary.skipped', 1);

    expect(entityTableSnapshot())->toBe($before);
});

it('counts two same-title leads for different contacts as two creations', function () {
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();
    $admin = getDefaultAdmin();

    $leadSourceId = DB::table('lead_sources')->value('id');
    $leadTypeId = DB::table('lead_types')->value('id');

    $firstPerson = Person::create([
        'name' => 'Dry Run First Title Contact',
        'emails' => [['label' => 'work', 'value' => 'dry-run-first-title@example.test']],
        'user_id' => $admin->id,
    ]);

    $secondPerson = Person::create([
        'name' => 'Dry Run Second Title Contact',
        'emails' => [['label' => 'work', 'value' => 'dry-run-second-title@example.test']],
        'user_id' => $admin->id,
    ]);

    $csv = <<<CSV
id,title,description,lead_value,status,user_id,person_id,lead_source_id,lead_type_id,lead_pipeline_id,lead_pipeline_stage_id
,Dry Run Shared Title,For the first contact,250,1,{$admin->id},{$firstPerson->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}
,Dry Run Shared Title,For the second contact,750,1,{$admin->id},{$secondPerson->id},{$leadSourceId},{$leadTypeId},{$pipeline->id},{$stage->id}
CSV;

    $import = storeDryRunImport('leads', $csv);

    validateDryRunImport($import);

    $before = entityTableSnapshot();

    test()
        ->actingAs($admin, 'user')
        ->get(route('admin.settings.data_transfer.imports.dry_run', $import->id))
        ->assertOk()
        ->assertJsonPath('summary.created', 2)
        ->assertJsonPath('summary.skipped', 0);

    expect(entityTableSnapshot())->toBe($before);
});

it('refuses a dry run before the file has been validated', function () {
    $csv = <<<'CSV'
name,emails,user_id
Someone,"[{""label"": ""work"", ""value"": ""someone@example.test""}]",1
CSV;

    $import = storeDryRunImport('persons', $csv);

    $before = entityTableSnapshot();

    test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.dry_run', $import->id))
        ->assertStatus(400);

    expect(entityTableSnapshot())->toBe($before)
        ->and($import->fresh()->dry_run_summary)->toBeNull();
});

it('counts a delete import without deleting anything', function () {
    $person = Person::create([
        'name' => 'Deletable Contact',
        'emails' => [['label' => 'work', 'value' => 'deletable@example.test']],
        'user_id' => getDefaultAdmin()->id,
    ]);

    $csv = <<<'CSV'
name,emails,contact_numbers,organization_id,user_id
Deletable Contact,"[{""label"": ""work"", ""value"": ""deletable@example.test""}]","[{""label"": ""work"", ""value"": ""5550200""}]",,1
Never Stored,"[{""label"": ""work"", ""value"": ""never-stored@example.test""}]","[{""label"": ""work"", ""value"": ""5550201""}]",,1
CSV;

    $import = storeDryRunImport('persons', $csv, 'delete');

    validateDryRunImport($import);

    $before = entityTableSnapshot();

    test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.dry_run', $import->id))
        ->assertOk()
        ->assertJsonPath('summary.deleted', 1)
        ->assertJsonPath('summary.created', 0);

    expect(entityTableSnapshot())->toBe($before)
        ->and(Person::query()->whereKey($person->id)->exists())->toBeTrue();
});

it('counts exactly what the real import then does', function () {
    $admin = getDefaultAdmin();

    $existing = Person::create([
        'name' => 'Existing Contact',
        'emails' => [['label' => 'work', 'value' => 'counted-existing@example.test']],
        'contact_numbers' => [['label' => 'work', 'value' => '5550100']],
        'job_title' => 'Buyer',
        'user_id' => $admin->id,
    ]);

    $csv = <<<CSV
name,emails,contact_numbers,organization_id,user_id
Existing Contact,"[{""label"": ""work"", ""value"": ""counted-existing@example.test""}]","[{""label"": ""work"", ""value"": ""5550100""}]",,{$admin->id}
Counted New A,"[{""label"": ""work"", ""value"": ""counted-a@example.test""}]","[{""label"": ""work"", ""value"": ""5550101""}]",,{$admin->id}
Counted New B,"[{""label"": ""work"", ""value"": ""counted-b@example.test""}]","[{""label"": ""work"", ""value"": ""5550102""}]",,{$admin->id}
CSV;

    $import = storeDryRunImport('persons', $csv);

    validateDryRunImport($import);

    $dryRun = test()
        ->actingAs($admin, 'user')
        ->get(route('admin.settings.data_transfer.imports.dry_run', $import->id))
        ->assertOk()
        ->json('summary');

    $personsBefore = Person::query()->count();

    test()
        ->actingAs($admin, 'user')
        ->get(route('admin.settings.data_transfer.imports.start', $import->id))
        ->assertOk();

    expect(Person::query()->count() - $personsBefore)->toBe($dryRun['created'])
        ->and(Person::query()->whereKey($existing->id)->exists())->toBeTrue()
        ->and(Person::query()->whereJsonContains('emails', [['value' => 'counted-a@example.test']])->exists())->toBeTrue();
});
