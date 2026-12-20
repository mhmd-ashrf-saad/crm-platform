@props([
    'src' => null,
    'isMultiRow' => false,
    'toolbarLeftBefore' => null,
    'toolbarLeftAfter' => null,
    'toolbarRightBefore' => null,
    'toolbarRightAfter' => null,
    'defaultColumns' => null,
])

@php
    $legacySlotPattern = '/<template\s+#(header|body|search|filter|mass-action|pagination)\b/';

    $usesLegacyRenderer = preg_match($legacySlotPattern, (string) $slot) === 1;
@endphp

@if ($usesLegacyRenderer)
    @include('admin::components.datagrid.legacy')
@else
    @php
        $uid = 'dg-'.\Illuminate\Support\Str::random(6);

        $labels = [
            'search' => trans('admin::app.components.datagrid.toolbar.search.title'),
            'filter' => trans('admin::app.components.datagrid.toolbar.filter.title'),
            'filters' => trans('admin::app.components.datagrid.filters.title'),
            'select' => trans('admin::app.components.datagrid.filters.select'),
            'from' => trans('admin::app.components.datagrid.filters.from'),
            'to' => trans('admin::app.components.datagrid.filters.to'),
            'removeFilter' => trans('admin::app.components.datagrid.filters.remove-filter'),
            'customFilters' => trans('admin::app.components.datagrid.filters.custom-filters.title'),
            'clearAll' => trans('admin::app.components.datagrid.filters.custom-filters.clear-all'),
            'searchableHint' => trans('admin::app.components.datagrid.filters.dropdown.searchable.at-least-two-chars'),
            'noResults' => trans('admin::app.components.datagrid.filters.dropdown.searchable.no-results'),
            'booleanTrue' => trans('admin::app.components.datagrid.filters.boolean-options.true'),
            'booleanFalse' => trans('admin::app.components.datagrid.filters.boolean-options.false'),
            'applyFilters' => trans('admin::app.components.datagrid.toolbar.filter.apply-filters-btn'),
            'saveFilter' => trans('admin::app.components.datagrid.toolbar.filter.save-filter'),
            'updateFilter' => trans('admin::app.components.datagrid.toolbar.filter.update-filter'),
            'saveBtn' => trans('admin::app.components.datagrid.toolbar.filter.save-btn'),
            'filterName' => trans('admin::app.components.datagrid.toolbar.filter.name'),
            'quickFilters' => trans('admin::app.components.datagrid.toolbar.filter.quick-filters'),
            'createNewFilter' => trans('admin::app.components.datagrid.toolbar.filter.create-new-filter'),
            'deleteFilter' => trans('admin::app.components.datagrid.toolbar.filter.delete-filter'),
            'nameRequired' => trans('admin::app.components.datagrid.toolbar.filter.name-required'),
            'deleteError' => trans('admin::app.components.datagrid.toolbar.filter.delete-error'),
            'emptyFilterTitle' => trans('admin::app.components.datagrid.toolbar.filter.empty-title'),
            'emptyFilterDescription' => trans('admin::app.components.datagrid.toolbar.filter.empty-description'),
            'perPage' => trans('admin::app.components.datagrid.toolbar.per-page'),
            'of' => trans('admin::app.components.datagrid.toolbar.of'),
            'selected' => trans('admin::app.components.datagrid.toolbar.selected'),
            'columnSettings' => trans('admin::app.components.datagrid.toolbar.column-settings.title'),
            'previousPage' => trans('admin::app.common.previous-page'),
            'nextPage' => trans('admin::app.common.next-page'),
            'sortedAscending' => trans('admin::app.common.sorted-ascending'),
            'sortedDescending' => trans('admin::app.common.sorted-descending'),
            'selectAll' => trans('admin::app.common.select-all-records'),
            'loading' => trans('admin::app.components.datagrid.table.loading'),
            'label' => trans('admin::app.components.datagrid.table.label'),
            'actions' => trans('admin::app.components.datagrid.table.actions'),
            'selectRecord' => trans('admin::app.components.datagrid.table.select-record'),
            'emptyTitle' => trans('admin::app.components.datagrid.table.no-records-available'),
            'emptyDescription' => trans('admin::app.components.datagrid.table.no-records-description'),
            'tableLabel' => trans('admin::app.components.datagrid.table.label'),
            'back' => trans('admin::app.components.datagrid.toolbar.filter.back-btn'),
            'clearSelection' => trans('admin::app.components.datagrid.table.clear-selection'),
            'noRecordsSelected' => trans('admin::app.components.datagrid.index.no-records-selected'),
            'confirmQuestion' => trans('admin::app.components.modal.confirm.message'),
        ];

        $config = [
            'src' => $src,
            'locale' => app()->getLocale(),
            'dir' => in_array(app()->getLocale(), ['ar', 'fa'], true) ? 'rtl' : 'ltr',
            'labels' => $labels,
            'csrf' => csrf_token(),
            'uid' => $uid,
            'defaultColumns' => is_array($defaultColumns) ? array_values($defaultColumns) : null,
            'urls' => [
                'savedFilters' => route('admin.datagrid.saved_filters.index'),
                'savedFiltersStore' => route('admin.datagrid.saved_filters.store'),
                'savedFiltersUpdate' => route('admin.datagrid.saved_filters.update', ':id'),
                'savedFiltersDestroy' => route('admin.datagrid.saved_filters.destroy', ':id'),
                'lookup' => route('admin.datagrid.look_up'),
            ],
            'slots' => [
                'leftBefore' => filled(trim((string) $toolbarLeftBefore)),
                'leftAfter' => filled(trim((string) $toolbarLeftAfter)),
                'rightBefore' => filled(trim((string) $toolbarRightBefore)),
                'rightAfter' => filled(trim((string) $toolbarRightAfter)),
            ],
        ];
    @endphp

    {!! view_render_event('admin.components.datagrid.column_settings.before') !!}

    {{-- Toolbar slot content stays inside #app so the root Vue app compiles it (v-dropdown etc.); the island moves the nodes into its toolbar targets on mount. --}}
    <div class="t-datagrid-slot-sources" hidden>
        @if ($config['slots']['leftBefore'])
            <div data-datagrid-slot="leftBefore-{{ $uid }}">{{ $toolbarLeftBefore }}</div>
        @endif

        @if ($config['slots']['leftAfter'])
            <div data-datagrid-slot="leftAfter-{{ $uid }}">{{ $toolbarLeftAfter }}</div>
        @endif

        @if ($config['slots']['rightBefore'])
            <div data-datagrid-slot="rightBefore-{{ $uid }}">{{ $toolbarRightBefore }}</div>
        @endif

        @if ($config['slots']['rightAfter'])
            <div data-datagrid-slot="rightAfter-{{ $uid }}">{{ $toolbarRightAfter }}</div>
        @endif
    </div>

    <x-sijilna-ui::island
        name="record-table"
        :config="$config"
    />

    {!! view_render_event('admin.components.datagrid.column_settings.after') !!}
@endif
