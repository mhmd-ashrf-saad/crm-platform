<?php

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(DatabaseTransactions::class);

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

it('preserves a custom-named US AE keeper when only its siblings carry seeded names', function () {
    // The shared test table already carries the unique index, so the
    // duplicate rows this case needs cannot be inserted into it. The
    // migration's own up() therefore runs against a throwaway database
    // named from the current test database and dropped in finally;
    // the shared table and its index are never touched. A temporary
    // table would not do: information_schema would still report the
    // real table's index, and up() would skip adding its own.
    $currentDatabase = (string) config('database.connections.mysql.database');
    $scratchDatabase = $currentDatabase.'_gv7_'.bin2hex(random_bytes(4));
    $connection = 'country_states_migration_test';
    $serverConnection = 'country_states_server_test';

    expect($scratchDatabase)->toMatch('/\A[A-Za-z0-9_]+_gv7_[0-9a-f]{8}\z/')
        ->and($scratchDatabase)->not->toBe($currentDatabase);

    // Creating and dropping a database is DDL, which would implicitly
    // commit this test's transaction on the default connection, so both
    // run on a server connection with no database selected.
    config(['database.connections.'.$serverConnection => array_merge(
        config('database.connections.mysql'),
        ['name' => $serverConnection, 'database' => '']
    )]);

    config(['database.connections.'.$connection => array_merge(
        config('database.connections.mysql'),
        ['name' => $connection, 'database' => $scratchDatabase]
    )]);

    $previousDefault = config('database.default');

    $rows = null;
    $hasIndex = false;
    $duplicateRejected = false;

    DB::connection($serverConnection)->statement("CREATE DATABASE `{$scratchDatabase}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    try {
        config(['database.default' => $connection]);
        DB::purge($connection);
        DB::reconnect($connection);

        Schema::create('country_states', function (Blueprint $table) {
            $table->id();
            $table->string('country_code');
            $table->string('code');
            $table->string('name');
            $table->unsignedBigInteger('country_id')->nullable();
            $table->timestamps();
        });

        DB::table('country_states')->insert([
            ['id' => 101, 'country_code' => 'US', 'code' => 'AE', 'name' => 'Custom Armed Forces Label', 'country_id' => 1],
            ['id' => 102, 'country_code' => 'US', 'code' => 'AE', 'name' => 'Armed Forces Canada', 'country_id' => 1],
            ['id' => 103, 'country_code' => 'US', 'code' => 'AE', 'name' => 'Armed Forces Europe', 'country_id' => 1],
            ['id' => 104, 'country_code' => 'US', 'code' => 'AE', 'name' => 'Armed Forces Middle East', 'country_id' => 1],
        ]);

        $migration = require dirname(__DIR__, 2).
            '/packages/Webkul/Core/src/Database/Migrations/2026_12_13_200000_add_unique_index_to_country_states_table.php';

        $migration->up();

        $rows = DB::table('country_states')
            ->where('country_code', 'US')
            ->where('code', 'AE')
            ->orderBy('id')
            ->get();

        $hasIndex = Schema::hasIndex('country_states', 'country_states_country_code_code_unique');

        try {
            DB::table('country_states')->insert([
                'id' => 105, 'country_code' => 'US', 'code' => 'AE', 'name' => 'Armed Forces Europe', 'country_id' => 1,
            ]);
        } catch (QueryException) {
            $duplicateRejected = true;
        }
    } finally {
        config(['database.default' => $previousDefault]);
        DB::purge($connection);

        if (preg_match('/\A[A-Za-z0-9_]+_gv7_[0-9a-f]{8}\z/', $scratchDatabase) === 1) {
            try {
                DB::connection($serverConnection)->statement("DROP DATABASE IF EXISTS `{$scratchDatabase}`");
            } catch (Throwable) {
                // A leftover throwaway database is untidy, not incorrect; the next run uses a new name.
            }
        }

        DB::purge($serverConnection);
    }

    expect($rows)->not->toBeNull()
        ->and($rows->count())->toBe(1)
        ->and($rows->first()->id)->toBe(101)
        ->and($rows->first()->name)->toBe('Custom Armed Forces Label')
        ->and($hasIndex)->toBeTrue()
        ->and($duplicateRejected)->toBeTrue();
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
