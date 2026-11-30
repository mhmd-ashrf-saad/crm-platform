<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

// The suite had no CSV/XLSX export test at all, so nothing exercised maatwebsite/excel or
// phpspreadsheet end to end; this covers the datagrid download path those two packages back.
function dataGridExportAdmin(): User
{
    $role = Role::create([
        'name' => 'datagrid-export-'.uniqid(),
        'description' => 'test',
        'permission_type' => 'all',
    ]);

    return User::create([
        'name' => 'DataGrid Export User',
        'email' => uniqid().'@example.com',
        'password' => bcrypt('password'),
        'status' => 1,
        'view_permission' => 'global',
        'role_id' => $role->id,
    ]);
}

function requestPersonExport(string $format)
{
    return test()
        ->actingAs(dataGridExportAdmin(), 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get(route('admin.contacts.persons.index', ['export' => 1, 'format' => $format]));
}

function exportedBytes($response): string
{
    return (string) $response->baseResponse->getFile()->getContent();
}

beforeEach(function () {
    DB::table('persons')->insert([
        'name' => 'Exportable Person '.uniqid(),
        'emails' => json_encode([['value' => 'exportable@example.invalid', 'label' => 'work']]),
        'contact_numbers' => json_encode([]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
});

it('exports the persons datagrid as csv', function () {
    $response = requestPersonExport('csv');

    $response->assertOk();

    expect($response->headers->get('content-type'))->toStartWith('text/csv');

    $csv = exportedBytes($response);

    expect($csv)->toContain('Exportable Person')
        ->and($csv)->toContain('exportable@example.invalid')
        ->and(substr_count($csv, "\n"))->toBeGreaterThan(1);
});

it('exports the persons datagrid as xlsx', function () {
    $response = requestPersonExport('xlsx');

    $response->assertOk();

    expect($response->headers->get('content-type'))
        ->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $bytes = exportedBytes($response);

    // An xlsx is a zip container: the signature proves phpspreadsheet wrote a real workbook.
    expect($bytes)->toStartWith("PK\x03\x04")
        ->and(strlen($bytes))->toBeGreaterThan(1000);
});
