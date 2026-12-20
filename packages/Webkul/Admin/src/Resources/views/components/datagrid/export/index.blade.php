@props([
    'src',
    'permission' => null,
    'googleContactsSrc' => null,
])

@php
    $exportControlVisible = $permission === null || bouncer()->hasPermission($permission);

    $exportLabels = [
        'export' => trans('admin::app.export.export'),
        'download' => trans('admin::app.export.download'),
        'format' => trans('admin::app.export.format'),
        'csv' => trans('admin::app.export.csv'),
        'xls' => trans('admin::app.export.xls'),
        'xlsx' => trans('admin::app.export.xlsx'),
        'googleContacts' => trans('admin::app.export.google-contacts'),
        'noRecords' => trans('admin::app.export.no-records'),
        'googleInProgress' => trans('admin::app.export.google-contacts-in-progress'),
        'googleTotal' => trans('admin::app.export.google-contacts-total'),
        'googleExported' => trans('admin::app.export.google-contacts-exported'),
        'googleDuplicate' => trans('admin::app.export.google-contacts-duplicate'),
        'googleFailed' => trans('admin::app.export.google-contacts-failed'),
        'googleSummary' => trans('admin::app.export.google-contacts-summary'),
        'close' => trans('admin::app.common.close'),
    ];

    $exportConfig = [
        'src' => $src,
        'googleContactsSrc' => $googleContactsSrc,
        'labels' => $exportLabels,
    ];
@endphp

@if ($exportControlVisible)
    <v-datagrid-export>
        <x-sijilna-ui::island
            name="record-table-export"
            :config="$exportConfig"
        />
    </v-datagrid-export>
@endif
