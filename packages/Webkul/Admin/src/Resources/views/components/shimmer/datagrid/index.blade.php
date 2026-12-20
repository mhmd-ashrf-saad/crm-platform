@props(['isMultiRow' => false])

<div class="t-datagrid t-datagrid--shimmer" aria-hidden="true">
    <x-admin::shimmer.datagrid.toolbar />

    <div class="t-datagrid__skeleton">
        <x-admin::shimmer.datagrid.table.head :isMultiRow="$isMultiRow" />

        <x-admin::shimmer.datagrid.table.body :isMultiRow="$isMultiRow" />
    </div>
</div>
