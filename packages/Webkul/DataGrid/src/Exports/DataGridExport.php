<?php

namespace Webkul\DataGrid\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Webkul\DataGrid\DataGrid;

class DataGridExport implements FromQuery, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping
{
    /** Cell types kept as numbers and dates; every other column is written as text. */
    protected const TYPED_COLUMN_TYPES = ['integer', 'float', 'boolean', 'date', 'datetime'];

    protected DefaultValueBinder $defaultValueBinder;

    /** Create a new instance. */
    public function __construct(protected DataGrid $datagrid)
    {
        $this->defaultValueBinder = new DefaultValueBinder;
    }

    /** Query. */
    public function query(): mixed
    {
        return $this->datagrid->getQueryBuilder();
    }

    /** Headings. */
    public function headings(): array
    {
        return collect($this->exportableColumns())
            ->map(fn ($column) => $column->getLabel())
            ->toArray();
    }

    /** Map each row for export. */
    public function map(mixed $record): array
    {
        return collect($this->exportableColumns())
            ->map(fn ($column) => $column->resolveExportValue($record))
            ->toArray();
    }

    /** `+966500000000` and `20000.0000` are re-typed by the binder unless their column is text. */
    public function bindValue(Cell $cell, $value): bool
    {
        $column = $this->columnAt($cell);

        if ($cell->getRow() !== 1 && $column && in_array($column->getType(), self::TYPED_COLUMN_TYPES, true)) {
            return $this->defaultValueBinder->bindValue($cell, $value);
        }

        $cell->setValueExplicit(is_scalar($value) ? (string) $value : '', DataType::TYPE_STRING);

        return true;
    }

    /** Exportable columns, in the order headings() and map() write them. */
    protected function exportableColumns(): array
    {
        return collect($this->datagrid->getColumns())
            ->filter(fn ($column) => $column->getExportable())
            ->values()
            ->all();
    }

    /** The column whose cell this is, or null past the last one. */
    protected function columnAt(Cell $cell): mixed
    {
        return $this->exportableColumns()[Coordinate::columnIndexFromString($cell->getColumn()) - 1] ?? null;
    }
}
