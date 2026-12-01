<?php

use Webkul\DataGrid\Column;

function searchTermColumn(array $column): Column
{
    return Column::resolveType($column);
}

function stateDropdownColumn(array $overrides = []): Column
{
    return searchTermColumn($overrides + [
        'index' => 'state',
        'label' => 'State',
        'type' => 'string',
        'searchable' => true,
        'filterable' => true,
        'filterable_type' => 'dropdown',
        'filterable_options' => [
            ['value' => 'completed', 'label' => 'Completed'],
            ['value' => 'validated', 'label' => 'Validated'],
        ],
    ]);
}

it('keeps the typed term alone when the column declares no label map', function () {
    $column = searchTermColumn(['index' => 'name', 'label' => 'Name', 'type' => 'string']);

    expect($column->resolveSearchTerms('Com'))->toBe(['Com']);
});

it('adds the identifier a matched label names, keeping the typed term', function () {
    expect(stateDropdownColumn()->resolveSearchTerms('Completed'))->toBe(['Completed', 'completed']);
});

it('matches a label case-insensitively by any fragment', function () {
    expect(stateDropdownColumn()->resolveSearchTerms('compl'))->toBe(['compl', 'completed']);
});

it('does not expand a one-character term', function () {
    expect(stateDropdownColumn()->resolveSearchTerms('C'))->toBe(['C']);
});

it('honours an explicit label map over the one derived from the dropdown options', function () {
    $column = stateDropdownColumn(['filterable_value_map' => ['Done' => 'completed']]);

    expect($column->resolveSearchTerms('Done'))->toBe(['Done', 'completed'])
        ->and($column->resolveSearchTerms('Completed'))->toBe(['Completed']);
});

it('opts out of the derived map when the map is declared empty', function () {
    expect(stateDropdownColumn(['filterable_value_map' => []])->resolveSearchTerms('Completed'))
        ->toBe(['Completed']);
});
