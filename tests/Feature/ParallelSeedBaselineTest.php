<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

it('seeds the default lead pipeline into a freshly created parallel worker database', function () {
    $pipeline = DB::table('lead_pipelines')
        ->where('id', 1)
        ->where('is_default', 1)
        ->first();

    expect($pipeline)->not->toBeNull(
        'The seeded default lead pipeline (id 1, is_default 1) is missing in this test database; '.
        'run `make test-db` to purge stale parallel worker databases and re-seed.'
    );
});

it('seeds the persons name attribute into a freshly created parallel worker database', function () {
    $exists = DB::table('attributes')
        ->where('entity_type', 'persons')
        ->where('code', 'name')
        ->exists();

    expect($exists)->toBeTrue(
        'The seeded persons.name attribute is missing in this test database; '.
        'run `make test-db` to purge stale parallel worker databases and re-seed.'
    );
});
