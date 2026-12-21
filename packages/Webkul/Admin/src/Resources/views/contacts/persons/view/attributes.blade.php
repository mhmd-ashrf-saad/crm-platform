{!! view_render_event('admin.contacts.persons.view.attributes.before', ['person' => $person]) !!}

<section class="t-record-panel t-record-attributes">
    <div class="t-record-panel__header">
        <h4 class="t-record-panel__title">
            @lang('admin::app.contacts.persons.view.about-person')
        </h4>

        @if (bouncer()->hasPermission('contacts.persons.edit'))
            <a
                href="{{ route('admin.contacts.persons.edit', $person->id) }}"
                class="t-icon-btn t-icon-btn--sm"
                target="_blank"
                aria-label="@lang('admin::app.common.edit')"
                title="@lang('admin::app.common.edit')"
            >
                <svg class="t-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="16" height="16" aria-hidden="true"><path d="M4 20h4l10-10-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
            </a>
        @endif
    </div>

    {!! view_render_event('admin.contacts.persons.view.attributes.form_controls.before', ['person' => $person]) !!}

    <x-admin::form
        v-slot="{ meta, errors, handleSubmit }"
        as="div"
        ref="modalForm"
    >
        <form @submit="handleSubmit($event, () => {})">
            {!! view_render_event('admin.contacts.persons.view.attributes.form_controls.attributes_view.before', ['person' => $person]) !!}

            <x-admin::attributes.view
                :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                    'entity_type' => 'persons',
                    ['code', 'NOTIN', ['name']]
                ])"
                :entity="$person"
                :url="route('admin.contacts.persons.update', $person->id)"
                :allow-edit="true"
            />

            {!! view_render_event('admin.contacts.persons.view.attributes.form_controls.attributes_view.after', ['person' => $person]) !!}
        </form>
    </x-admin::form>

    {!! view_render_event('admin.contacts.persons.view.attributes.form_controls.after', ['person' => $person]) !!}
</section>

{!! view_render_event('admin.contacts.persons.view.attributes.before', ['person' => $person]) !!}
