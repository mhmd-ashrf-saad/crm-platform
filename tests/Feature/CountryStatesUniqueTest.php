<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

function countryStatesSeed(): array
{
    $path = dirname(__DIR__, 2).'/packages/Webkul/Installer/src/Data/states.json';

    return json_decode(file_get_contents($path), true);
}

function ensureUsCountry(): int
{
    $id = DB::table('countries')->where('code', 'US')->value('id');

    if ($id === null) {
        $id = DB::table('countries')->insertGetId(['code' => 'US', 'name' => 'United States']);
    }

    return (int) $id;
}

it('seeds no duplicate country_code and code pair', function () {
    $pairs = array_map(
        fn ($row) => $row['country_code'].'|'.$row['code'],
        countryStatesSeed()
    );

    expect($pairs)->toHaveCount(count(array_unique($pairs)));

    $armedForces = array_values(array_filter(
        countryStatesSeed(),
        fn ($row) => $row['country_code'] === 'US' && $row['code'] === 'AE'
    ));

    expect($armedForces)->toHaveCount(1)
        ->and($armedForces[0]['name'])->toBe('Armed Forces Africa, Canada, Europe and Middle East');

    $arabic = json_decode(
        file_get_contents(dirname(__DIR__, 2).'/packages/Webkul/Installer/src/Data/states-ar.json'),
        true
    );

    expect($arabic['names']['US']['AE'] ?? null)
        ->toBe('القوات المسلحة في أفريقيا وكندا وأوروبا والشرق الأوسط');
});

it('has a unique index on country_code and code', function () {
    $index = collect(Schema::getIndexes('country_states'))->first(
        fn ($candidate) => ($candidate['unique'] ?? false)
            && ($candidate['columns'] ?? []) === ['country_code', 'code']
    );

    expect($index)->not->toBeNull();
});

it('resolves US AE to the single combined row and rejects a second row', function () {
    $countryId = ensureUsCountry();

    DB::table('country_states')
        ->where('country_code', 'US')
        ->where('code', 'AE')
        ->delete();

    DB::table('country_states')->insert([
        'country_code' => 'US',
        'code' => 'AE',
        'name' => 'Armed Forces Africa, Canada, Europe and Middle East',
        'country_id' => $countryId,
    ]);

    expect(core()->state_name('AE', 'US'))
        ->toBe('Armed Forces Africa, Canada, Europe and Middle East')
        ->and(core()->findStateByCountryCode('US', 'AE')->name)
        ->toBe('Armed Forces Africa, Canada, Europe and Middle East')
        ->and(DB::table('country_states')->where('country_code', 'US')->where('code', 'AE')->count())
        ->toBe(1);

    expect(fn () => DB::table('country_states')->insert([
        'country_code' => 'US',
        'code' => 'AE',
        'name' => 'Armed Forces Europe',
        'country_id' => $countryId,
    ]))->toThrow(QueryException::class);
});

it('keeps migration up on an already migrated database a no-op', function () {
    $migration = require dirname(__DIR__, 2).
        '/packages/Webkul/Core/src/Database/Migrations/2026_12_13_200000_add_unique_index_to_country_states_table.php';

    $before = DB::table('country_states')
        ->where('country_code', 'US')
        ->where('code', 'AE')
        ->orderBy('id')
        ->get(['id', 'country_code', 'code', 'name', 'country_id']);

    $migration->up();
    $migration->up();

    $after = DB::table('country_states')
        ->where('country_code', 'US')
        ->where('code', 'AE')
        ->orderBy('id')
        ->get(['id', 'country_code', 'code', 'name', 'country_id']);

    expect($after->all())->toEqual($before->all());
});
