<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Contact\Models\Person;
use Webkul\DataTransfer\Helpers\ImportReverser;
use Webkul\DataTransfer\Models\Import;
use Webkul\Quote\Models\Quote;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config([
        'filesystems.disks.public.root' => storage_path('framework/testing/data-transfer-reverse-'.Str::random(8)),
        'filesystems.disks.public.driver' => 'local',
    ]);

    Storage::forgetDisk('public');
});

afterEach(function () {
    File::deleteDirectory(config('filesystems.disks.public.root'));
});

function storeReverseImport(string $type, string $csv, string $action = 'append'): Import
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

function runReverseImport(Import $import): void
{
    test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk();

    test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.data_transfer.imports.start', $import->id))
        ->assertOk();
}

function reversePersonImport(string $email, string $name, array $extraColumns = [], array $extraValues = []): array
{
    $admin = getDefaultAdmin();

    $columns = array_merge(
        ['name', 'emails', 'contact_numbers', 'organization_id', 'job_title', 'user_id'],
        $extraColumns
    );

    $values = array_merge([
        $name,
        '[{"label": "work", "value": "'.$email.'"}]',
        '[{"label": "work", "value": "5567'.random_int(100, 999).'"}]',
        '',
        'Buyer',
        (string) $admin->id,
    ], $extraValues);

    $quoteCell = fn (string $value) => str_contains($value, ',') || str_contains($value, '"')
        ? '"'.str_replace('"', '""', $value).'"'
        : $value;

    $csv = implode(',', $columns)."\n".implode(',', array_map($quoteCell, $values))."\n";

    $import = storeReverseImport('persons', $csv);

    runReverseImport($import);

    $person = Person::query()
        ->where('name', $name)
        ->firstOrFail();

    return [$person, $import];
}

it('deletes a created person and its attribute values when reversing its import', function () {
    $attribute = webFormAttributeFor('persons', 'reverse_note');

    [$person, $import] = reversePersonImport(
        'reverse-clean@example.test',
        'Reverse Clean Contact',
        [$attribute->code],
        ['legacy note from the spreadsheet'],
    );

    expect(DB::table('attribute_values')
        ->where('entity_type', 'persons')
        ->where('entity_id', $person->id)
        ->where('attribute_id', $attribute->id)
        ->value('text_value'))->toBe('legacy note from the spreadsheet')
        ->and(DB::table('import_ledger')->where('import_id', $import->id)->value('snapshot_hash'))
        ->not->toBeEmpty();

    $report = app(ImportReverser::class)->reverse($import->id);

    expect($report['rows'])->toHaveCount(1)
        ->and($report['rows'][0]['status'])->toBe('reversed')
        ->and($report['rows'][0]['entity_id'])->toBe((int) $person->id)
        ->and(Person::query()->whereKey($person->id)->exists())->toBeFalse()
        ->and(DB::table('attribute_values')
            ->where('entity_type', 'persons')
            ->where('entity_id', $person->id)
            ->exists())->toBeFalse()
        ->and(DB::table('import_ledger')->where('import_id', $import->id)->value('reversed_at'))
        ->not->toBeNull();

    $again = app(ImportReverser::class)->reverse($import->id);

    expect($again['rows'][0]['status'])->toBe('already-reversed');
});

it('refuses to reverse a person a quote was added to after the import, and the quote survives', function () {
    [$person, $import] = reversePersonImport('reverse-quoted@example.test', 'Reverse Quoted Contact');

    $quote = Quote::create([
        'subject' => 'Quote written after the import',
        'person_id' => $person->id,
        'user_id' => getDefaultAdmin()->id,
        'grand_total' => 100,
    ]);

    $report = app(ImportReverser::class)->reverse($import->id);

    expect($report['rows'][0]['status'])->toBe('refused')
        ->and($report['rows'][0]['reason'])->toBe('has-related-records:quotes')
        ->and(Person::query()->whereKey($person->id)->exists())->toBeTrue()
        ->and(Quote::query()->whereKey($quote->id)->exists())->toBeTrue()
        ->and(DB::table('import_ledger')->where('import_id', $import->id)->value('reversed_at'))
        ->toBeNull();
});

it('refuses to reverse a created record modified since the import', function () {
    [$person, $import] = reversePersonImport('reverse-edited@example.test', 'Reverse Edited Contact');

    $person->forceFill(['job_title' => 'Edited by hand after import'])->save();

    $report = app(ImportReverser::class)->reverse($import->id);

    expect($report['rows'][0]['status'])->toBe('refused')
        ->and($report['rows'][0]['reason'])->toBe('modified-since-import')
        ->and(Person::query()->whereKey($person->id)->value('job_title'))
        ->toBe('Edited by hand after import');
});

it('refuses to reverse an import row that carries no snapshot', function () {
    [$person, $import] = reversePersonImport('reverse-legacy@example.test', 'Reverse Legacy Contact');

    DB::table('import_ledger')
        ->where('import_id', $import->id)
        ->update(['snapshot_hash' => null]);

    $report = app(ImportReverser::class)->reverse($import->id);

    expect($report['rows'][0]['status'])->toBe('refused')
        ->and($report['rows'][0]['reason'])->toBe('no-snapshot-cannot-prove-untouched')
        ->and(Person::query()->whereKey($person->id)->exists())->toBeTrue();
});

it('refuses to reverse an update, reporting that no before-image exists', function () {
    $admin = getDefaultAdmin();

    $person = Person::create([
        'name' => 'Reverse Updated Contact',
        'emails' => [['label' => 'work', 'value' => 'reverse-updated@example.test']],
        'contact_numbers' => [['label' => 'work', 'value' => '5567101']],
        'job_title' => 'Buyer',
        'user_id' => $admin->id,
    ]);

    $csv = "name,emails,contact_numbers,organization_id,job_title,user_id\n"
        .'Reverse Updated Contact,"[{""label"": ""work"", ""value"": ""reverse-updated@example.test""}]","[{""label"": ""work"", ""value"": ""5567101""}]",,Head of Sales,'.$admin->id."\n";

    $import = storeReverseImport('persons', $csv);

    runReverseImport($import);

    $report = app(ImportReverser::class)->reverse($import->id);

    expect($report['rows'])->toHaveCount(1)
        ->and($report['rows'][0]['action'])->toBe('update')
        ->and($report['rows'][0]['status'])->toBe('refused')
        ->and($report['rows'][0]['reason'])->toBe('update-not-reversible-no-before-image')
        ->and(Person::query()->whereKey($person->id)->value('job_title'))->toBe('Head of Sales');
});

it('changes nothing on a dry run and reverses through the artisan command', function () {
    [$person, $import] = reversePersonImport('reverse-command@example.test', 'Reverse Command Contact');

    $dryRun = app(ImportReverser::class)->reverse($import->id, dryRun: true);

    expect($dryRun['rows'][0]['status'])->toBe('would-reverse')
        ->and(Person::query()->whereKey($person->id)->exists())->toBeTrue();

    expect(Artisan::call('data-transfer:reverse-import', ['import' => $import->id]))->toBe(0)
        ->and(Person::query()->whereKey($person->id)->exists())->toBeFalse();
});
