{!! view_render_event('admin.leads.index.table.before') !!}

<x-admin::datagrid
    :src="route('admin.leads.index')"
    :default-columns="['title', 'stage', 'lead_value', 'expected_close_date', 'person_name', 'sales_person']"
>
    <x-slot:toolbar-right-after>
        @include('admin::leads.index.view-switcher')
    </x-slot>
</x-admin::datagrid>

{!! view_render_event('admin.leads.index.table.after') !!}
