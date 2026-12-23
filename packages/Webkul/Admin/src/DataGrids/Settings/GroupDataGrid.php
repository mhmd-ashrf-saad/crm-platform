<?php

namespace Webkul\Admin\DataGrids\Settings;

use Illuminate\Database\Query\Builder;
use Webkul\Admin\Queries\DataGrid\GroupQuery;
use Webkul\DataGrid\DataGrid;

class GroupDataGrid extends DataGrid
{
    public function __construct(protected GroupQuery $query) {}

    public function prepareQueryBuilder(): Builder
    {
        $queryBuilder = $this->query->build();

        $this->addFilter('id', 'groups.id');

        return $queryBuilder;
    }

    /**
     * Prepare columns.
     */
    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'id',
            'label' => trans('admin::app.settings.groups.index.datagrid.id'),
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'name',
            'type' => 'string',
            'label' => trans('admin::app.settings.groups.index.datagrid.name'),
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'description',
            'label' => trans('admin::app.settings.groups.index.datagrid.description'),
            'type' => 'string',
            'sortable' => false,
        ]);
    }

    /**
     * Prepare actions.
     */
    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('settings.user.groups.edit')) {
            $this->addAction([
                'index' => 'edit',
                'icon' => 'icon-edit',
                'title' => trans('admin::app.settings.groups.index.datagrid.edit'),
                'method' => 'GET',
                'url' => fn ($row) => route('admin.settings.groups.edit', $row->id),
            ]);
        }

        if (bouncer()->hasPermission('settings.user.groups.delete')) {
            $this->addAction([
                'index' => 'delete',
                'icon' => 'icon-delete',
                'title' => trans('admin::app.settings.groups.index.datagrid.delete'),
                'method' => 'DELETE',
                'url' => fn ($row) => route('admin.settings.groups.delete', $row->id),
            ]);
        }
    }
}
