<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Webkul\DataGrid\DataGrid;
use Webkul\DataGrid\Exports\DataGridExport;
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

function requestImportsExport(string $format = 'csv')
{
    return test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get(route('admin.settings.data_transfer.imports.index', ['export' => 1, 'format' => $format]));
}

/** One completed import row; the imports table is empty on every seeded instance. */
function insertImportRow(string $type, string $state, array $summary): int
{
    return DB::table('imports')->insertGetId([
        'state' => $state,
        'type' => $type,
        'action' => 'create',
        'validation_strategy' => 'stop-on-errors',
        'field_separator' => ',',
        'file_path' => 'imports/export-seam.csv',
        'summary' => json_encode($summary),
        'started_at' => now(),
        'completed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

/** Columns the export has to reach through its own seam, with no query behind them. */
function exportSeamGrid(string $phone, string $amount, int $quantity): DataGrid
{
    return new class($phone, $amount, $quantity) extends DataGrid
    {
        public function __construct(
            protected string $phone,
            protected string $amount,
            protected int $quantity
        ) {}

        public function prepareQueryBuilder()
        {
            return DB::table('persons')
                ->orderBy('persons.id')
                ->limit(1)
                ->selectRaw('? as phone, ? as amount, ? as quantity', [$this->phone, $this->amount, $this->quantity]);
        }

        public function prepareColumns()
        {
            $this->addColumn(['index' => 'phone', 'label' => 'Phone', 'type' => 'string']);

            $this->addColumn(['index' => 'amount', 'label' => 'Amount', 'type' => 'string']);

            $this->addColumn(['index' => 'quantity', 'label' => 'Quantity', 'type' => 'integer']);
        }
    };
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

it('maps a cell through the display closure, and through its plain-text declaration where one exists', function () {
    $grid = new class extends DataGrid
    {
        public function prepareQueryBuilder()
        {
            return DB::table('persons');
        }

        public function prepareColumns()
        {
            $this->addColumn([
                'index' => 'emphasised',
                'label' => 'Emphasised',
                'type' => 'string',
                'closure' => fn ($row) => '<b>Bold</b>',
                'export_closure' => fn ($row) => 'Bold',
            ]);

            $this->addColumn([
                'index' => 'plain',
                'label' => 'Plain',
                'type' => 'string',
            ]);
        }
    };

    $grid->prepareColumns();

    expect((new DataGridExport($grid))->map((object) ['plain' => 'raw']))->toBe(['Bold', 'raw']);
});

it('exports a labelled contact value without its label', function () {
    DB::table('persons')->insert([
        'name' => 'Labelled Person '.uniqid(),
        'emails' => json_encode([['value' => 'labelled-value@example.invalid', 'label' => 'personal']]),
        'contact_numbers' => json_encode([['value' => '+966500000123', 'label' => 'home']]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $csv = exportedBytes(requestPersonExport('csv'));

    expect($csv)->toContain('labelled-value@example.invalid')
        ->and($csv)->toContain('+966500000123')
        ->and($csv)->not->toContain('(personal)')
        ->and($csv)->not->toContain('(home)')
        ->and($csv)->not->toContain('(work)');
});

it('exports the imports grid summary as the sentence the grid prints, not the stored json', function () {
    insertImportRow('leads', 'completed', ['created' => 3, 'updated' => 5]);

    $csv = exportedBytes(requestImportsExport());

    $created = trans('admin::app.settings.data-transfer.imports.index.datagrid.created');
    $updated = trans('admin::app.settings.data-transfer.imports.index.datagrid.updated');

    expect($csv)->toContain($created.': 3')
        ->and($csv)->toContain($updated.': 5')
        ->and($csv)->not->toContain('{"created"');
});

it('exports translated imports columns as their labels, not their identifiers', function () {
    insertImportRow('leads', 'validated', ['created' => 0, 'updated' => 0]);

    $csv = exportedBytes(requestImportsExport());

    expect($csv)->toContain(trans('admin::app.settings.data-transfer.importers.leads.title'))
        ->and($csv)->toContain(trans('admin::app.settings.data-transfer.imports.index.datagrid.states.validated'))
        ->and($csv)->not->toContain('leads')
        ->and($csv)->not->toContain('validated');
});

it('writes a string-typed cell verbatim into an xlsx and keeps a numeric one numeric', function () {
    $grid = exportSeamGrid('+966500000000', '20000.0000', 20000);

    $grid->prepareColumns();

    $grid->setQueryBuilder();

    $bytes = Excel::raw(new DataGridExport($grid), ExcelFormat::XLSX);

    $path = tempnam(sys_get_temp_dir(), 'dgexport').'.xlsx';

    file_put_contents($path, $bytes);

    try {
        $sheet = IOFactory::load($path)->getActiveSheet();

        expect($sheet->getCell('A2')->getValue())->toBe('+966500000000')
            ->and($sheet->getCell('A2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getCell('B2')->getValue())->toBe('20000.0000')
            ->and($sheet->getCell('B2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getCell('C2')->getDataType())->toBe(DataType::TYPE_NUMERIC)
            ->and((float) $sheet->getCell('C2')->getValue())->toBe(20000.0);
    } finally {
        unlink($path);
    }
});
