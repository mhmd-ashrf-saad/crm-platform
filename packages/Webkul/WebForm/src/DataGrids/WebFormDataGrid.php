<?php

namespace Webkul\WebForm\DataGrids;

use Illuminate\Contracts\Database\Query\Builder;
use Webkul\DataGrid\DataGrid;
use Webkul\WebForm\Queries\WebFormQuery;

class WebFormDataGrid extends DataGrid
{
    public function __construct(protected WebFormQuery $query) {}

    /**
     * Prepare query builder.
     */
    public function prepareQueryBuilder(): Builder
    {
        $queryBuilder = $this->query->build();

        $this->addFilter('id', 'web_forms.id');

        return $queryBuilder;
    }

    /**
     * Prepare columns.
     */
    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'id',
            'label' => trans('admin::app.settings.webforms.index.datagrid.id'),
            'type' => 'string',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'title',
            'label' => trans('admin::app.settings.webforms.index.datagrid.title'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
        ]);
    }

    /**
     * Prepare actions.
     */
    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('settings.other_settings.web_forms.view')) {
            $this->addAction([
                'index' => 'view',
                'icon' => 'icon-eye',
                'title' => trans('admin::app.settings.webforms.index.datagrid.view'),
                'method' => 'GET',
                'url' => fn ($row) => route('admin.settings.web_forms.view', $row->id),
            ]);
        }

        if (bouncer()->hasPermission('settings.other_settings.web_forms.edit')) {
            $this->addAction([
                'index' => 'edit',
                'icon' => 'icon-edit',
                'title' => trans('admin::app.settings.webforms.index.datagrid.edit'),
                'method' => 'GET',
                'url' => fn ($row) => route('admin.settings.web_forms.edit', $row->id),
            ]);
        }

        if (bouncer()->hasPermission('settings.other_settings.web_forms.delete')) {
            $this->addAction([
                'index' => 'delete',
                'icon' => 'icon-delete',
                'title' => trans('admin::app.settings.webforms.index.datagrid.delete'),
                'method' => 'DELETE',
                'url' => fn ($row) => route('admin.settings.web_forms.delete', $row->id),
            ]);
        }
    }
}
