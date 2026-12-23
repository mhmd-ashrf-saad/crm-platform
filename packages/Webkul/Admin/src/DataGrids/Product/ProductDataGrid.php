<?php

namespace Webkul\Admin\DataGrids\Product;

use Illuminate\Database\Query\Builder;
use Webkul\Admin\DataGrids\Concerns\FormatsMoneyCells;
use Webkul\Admin\Queries\DataGrid\ProductQuery;
use Webkul\DataGrid\DataGrid;
use Webkul\Tag\Repositories\TagRepository;

class ProductDataGrid extends DataGrid
{
    use FormatsMoneyCells;

    public function __construct(protected ProductQuery $query) {}

    /**
     * Prepare query builder.
     */
    public function prepareQueryBuilder(): Builder
    {
        $queryBuilder = $this->query->build(request()->route('id'));

        $this->addFilter('id', 'products.id');
        $this->addFilter('sku', 'products.sku');
        $this->addFilter('name', 'products.name');
        $this->addFilter('price', 'products.price');
        $this->addFilter('total_in_stock', $this->query->totalInStockExpression());
        $this->addFilter('total_allocated', $this->query->totalAllocatedExpression());
        $this->addFilter('total_on_hand', $this->query->totalOnHandExpression());
        $this->addFilter('tag_name', 'tags.name');

        return $queryBuilder;
    }

    /**
     * Add columns.
     */
    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'sku',
            'label' => trans('admin::app.products.index.datagrid.sku'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'name',
            'label' => trans('admin::app.products.index.datagrid.name'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'price',
            'label' => trans('admin::app.products.index.datagrid.price'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => fn ($row) => $this->formatMoneyCell($row->price),
            'export_closure' => fn ($row) => $this->formatMoneyExportCell($row->price),
        ]);

        $this->addColumn([
            'index' => 'total_in_stock',
            'label' => trans('admin::app.products.index.datagrid.in-stock'),
            'type' => 'string',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'total_allocated',
            'label' => trans('admin::app.products.index.datagrid.allocated'),
            'type' => 'string',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'total_on_hand',
            'label' => trans('admin::app.products.index.datagrid.on-hand'),
            'type' => 'string',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'tag_name',
            'label' => trans('admin::app.products.index.datagrid.tag-name'),
            'type' => 'string',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'searchable_dropdown',
            'closure' => fn ($row) => $row->tag_name ?? '--',
            'filterable_options' => [
                'repository' => TagRepository::class,
                'column' => [
                    'label' => 'name',
                    'value' => 'name',
                ],
            ],
        ]);
    }

    /**
     * Prepare actions.
     */
    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('products.view')) {
            $this->addAction([
                'index' => 'view',
                'icon' => 'icon-eye',
                'title' => trans('admin::app.products.index.datagrid.view'),
                'method' => 'GET',
                'url' => fn ($row) => route('admin.products.view', $row->id),
            ]);
        }

        if (bouncer()->hasPermission('products.edit')) {
            $this->addAction([
                'index' => 'edit',
                'icon' => 'icon-edit',
                'title' => trans('admin::app.products.index.datagrid.edit'),
                'method' => 'GET',
                'url' => fn ($row) => route('admin.products.edit', $row->id),
            ]);
        }

        if (bouncer()->hasPermission('products.delete')) {
            $this->addAction([
                'index' => 'delete',
                'icon' => 'icon-delete',
                'title' => trans('admin::app.products.index.datagrid.delete'),
                'method' => 'DELETE',
                'url' => fn ($row) => route('admin.products.delete', $row->id),
            ]);
        }
    }

    /**
     * Prepare mass actions.
     */
    public function prepareMassActions(): void
    {
        if (bouncer()->hasPermission('products.delete')) {
            $this->addMassAction([
                'icon' => 'icon-delete',
                'title' => trans('admin::app.products.index.datagrid.delete'),
                'method' => 'POST',
                'url' => route('admin.products.mass_delete'),
            ]);
        }
    }

    public function getExportPermissionKey(): ?string
    {
        return 'products.export';
    }
}
