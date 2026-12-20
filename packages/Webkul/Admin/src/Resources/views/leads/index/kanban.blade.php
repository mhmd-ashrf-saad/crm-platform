{!! view_render_event('admin.leads.index.kanban.before') !!}

@php
    $labels = [
        'searchPlaceholder' => trans('admin::app.leads.index.kanban.toolbar.search.title'),
        'clearSearch' => trans('admin::app.leads.index.kanban.toolbar.search.clear'),
        'filter' => trans('admin::app.leads.index.kanban.toolbar.filters.filter'),
        'filters' => trans('admin::app.leads.index.kanban.toolbar.filters.filters'),
        'applyFilters' => trans('admin::app.leads.index.kanban.toolbar.filters.apply-filters'),
        'clearAll' => trans('admin::app.leads.index.kanban.toolbar.filters.clear-all'),
        'from' => trans('admin::app.leads.index.kanban.toolbar.filters.from'),
        'to' => trans('admin::app.leads.index.kanban.toolbar.filters.to'),
        'select' => trans('admin::app.leads.index.kanban.toolbar.filters.select'),
        'searchSelect' => trans('admin::app.leads.index.kanban.toolbar.filters.search-placeholder'),
        'noResults' => trans('admin::app.leads.index.kanban.toolbar.filters.no-results'),
        'removeFilter' => trans('admin::app.leads.index.kanban.toolbar.filters.remove-filter'),
        'cardSettings' => trans('admin::app.leads.index.kanban.toolbar.card-settings.title'),
        'cardFieldLabels' => [
            'contactPerson' => trans('admin::app.leads.index.kanban.toolbar.card-settings.contact-person'),
            'rottenDays' => trans('admin::app.leads.index.kanban.toolbar.card-settings.rotten-indicator'),
            'assignedUser' => trans('admin::app.leads.index.kanban.toolbar.card-settings.sales-person'),
            'leadValue' => trans('admin::app.leads.index.kanban.toolbar.card-settings.estimated-lead-value'),
            'source' => trans('admin::app.leads.index.kanban.toolbar.card-settings.source'),
            'type' => trans('admin::app.leads.index.kanban.toolbar.card-settings.lead-type'),
            'tags' => trans('admin::app.leads.index.kanban.toolbar.card-settings.tags'),
        ],
        'currentPipeline' => $pipeline->name,
        'allPipelines' => trans('admin::app.leads.index.view-switcher.all-pipelines'),
        'viewSwitcher' => trans('admin::app.leads.index.kanban.view-switcher'),
        'kanbanView' => trans('admin::app.leads.index.kanban.kanban-view'),
        'tableView' => trans('admin::app.leads.index.kanban.table-view'),
        'stageDialog' => [
            'title' => trans('admin::app.leads.index.kanban.stages.need-more-info'),
            'wonValue' => trans('admin::app.leads.index.kanban.stages.won-value'),
            'lostReason' => trans('admin::app.leads.index.kanban.stages.lost-reason'),
            'closedAt' => trans('admin::app.leads.index.kanban.stages.closed-at'),
            'save' => trans('admin::app.leads.index.kanban.stages.save-btn'),
            'cancel' => trans('admin::app.components.activities.actions.cancel'),
        ],
        'board' => [
            'emptyTitle' => trans('admin::app.leads.index.kanban.empty-list'),
            'emptyDescription' => trans('admin::app.leads.index.kanban.empty-list-description'),
            'createLead' => trans('admin::app.leads.index.kanban.create-lead-btn'),
            'rottenDays' => trans('admin::app.leads.index.kanban.rotten-days'),
            'movePrev' => trans('admin::app.leads.index.kanban.toolbar.move-prev'),
            'moveNext' => trans('admin::app.leads.index.kanban.toolbar.move-next'),
        ],
    ];

    $kanbanConfig = [
        'getUrl' => route('admin.leads.get'),
        'viewUrlTemplate' => route('admin.leads.view', '__LEAD_ID__'),
        'createUrl' => route('admin.leads.create'),
        'stageUpdateUrlTemplate' => route('admin.leads.stage.update', '__LEAD_ID__'),
        'lookupUrl' => route('admin.leads.kanban.look_up'),
        'indexUrl' => route('admin.leads.index'),
        'pipelineId' => $pipeline->id,
        'pipelines' => app('Webkul\Lead\Repositories\PipelineRepository')->all()->map(fn ($item) => [
            'id' => $item->id,
            'name' => $item->name,
        ])->values()->all(),
        'columns' => $columns ?? [],
        'labels' => $labels,
        'permissions' => [
            'create' => bouncer()->hasPermission('leads.create'),
        ],
    ];
@endphp

<div class="t-board-shell">
    {!! view_render_event('admin.leads.index.kanban.toolbar.before') !!}

    {!! view_render_event('admin.leads.index.kanban.search.before') !!}
    {!! view_render_event('admin.leads.index.kanban.search.after') !!}

    {!! view_render_event('admin.leads.index.kanban.filter.before') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.drawer.before') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.drawer.toggle_button.before') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.drawer.toggle_button.after') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.drawer.header.title.before') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.drawer.header.title.after') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.drawer.content.before') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.drawer.content.after') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.drawer.footer.before') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.drawer.footer.after') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.drawer.after') !!}
    {!! view_render_event('admin.leads.index.kanban.toolbar.filter.before') !!}
    {!! view_render_event('admin.leads.index.kanban.toolbar.filter.after') !!}
    {!! view_render_event('admin.leads.index.kanban.filter.after') !!}

    {!! view_render_event('admin.leads.index.kanban.toolbar.search.before') !!}
    {!! view_render_event('admin.leads.index.kanban.toolbar.search.after') !!}

    {!! view_render_event('admin.leads.index.kanban.toolbar.card_settings.before') !!}
    {!! view_render_event('admin.leads.index.kanban.card_settings.before') !!}
    {!! view_render_event('admin.leads.index.kanban.card_settings.dropdown.before') !!}
    {!! view_render_event('admin.leads.index.kanban.card_settings.dropdown.toggle_button.before') !!}
    {!! view_render_event('admin.leads.index.kanban.card_settings.dropdown.toggle_button.after') !!}
    {!! view_render_event('admin.leads.index.kanban.card_settings.dropdown.content.before') !!}
    {!! view_render_event('admin.leads.index.kanban.card_settings.dropdown.content.after') !!}
    {!! view_render_event('admin.leads.index.kanban.card_settings.dropdown.after') !!}
    {!! view_render_event('admin.leads.index.kanban.card_settings.after') !!}
    {!! view_render_event('admin.leads.index.kanban.toolbar.card_settings.after') !!}

    {!! view_render_event('admin.leads.index.kanban.toolbar.switcher.before') !!}
    {!! view_render_event('admin.leads.index.kanban.toolbar.switcher.after') !!}

    {!! view_render_event('admin.leads.index.kanban.toolbar.after') !!}

    {!! view_render_event('admin.leads.index.kanban.content.before') !!}

    {!! view_render_event('admin.leads.index.kanban.content.stage.header.before') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.header.after') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.body.before') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.body.after') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.before') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.header.before') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.header.after') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.title.before') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.title.after') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.tag.before') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.tag.after') !!}
    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.after') !!}

    <x-sijilna-ui::island name="record-board" :config="$kanbanConfig" />

    {!! view_render_event('admin.leads.index.kanban.content.after') !!}
</div>

{!! view_render_event('admin.leads.index.kanban.after') !!}
