<x-admin::layouts>
    <!--Page title -->
    <x-slot:title>
        @lang('admin::app.contacts.persons.create.title')
    </x-slot>

    {!! view_render_event('admin.persons.create.form.before') !!}

    <!--Create Page Form -->
    <x-admin::form
        :action="route('admin.contacts.persons.store')"
        enctype="multipart/form-data"
    >
        <div class="t-form-page">
            <!-- Header -->
            <header class="t-page-header t-page-header--sticky">
                <div class="t-page-header__copy">
                    {!! view_render_event('admin.persons.create.breadcrumbs.before') !!}

                    <!-- Breadcrumb -->
                    <x-admin::breadcrumbs name="contacts.persons.create" />

                    {!! view_render_event('admin.persons.create.breadcrumbs.after') !!}

                    <h1 class="t-page-header__title">
                        @lang('admin::app.contacts.persons.create.title')
                    </h1>
                </div>

                <div class="t-page-header__actions">
                    <!--
                        Back button. Same control, key and placement as the one on the configuration
                        form page (configuration/edit.blade.php): a transparent anchor ahead of the
                        primary button, so a create form opened by mistake can be left without saving.
                    -->
                    <a
                        href="{{ route('admin.contacts.persons.index') }}"
                        class="t-btn t-btn--tertiary"
                    >
                        @lang('admin::app.configuration.index.back')
                    </a>

                    {!! view_render_event('admin.persons.create.create_button.before') !!}

                    <!-- Create button for Person -->
                    <button
                        type="submit"
                        class="t-btn t-btn--primary"
                    >
                        @lang('admin::app.contacts.persons.create.save-btn')
                    </button>

                    {!! view_render_event('admin.persons.create.create_button.after') !!}
                </div>
            </header>

            <!-- Form fields -->
            <section class="t-form-card t-form-section">
                {!! view_render_event('admin.persons.create.form_controls.before') !!}

                <div class="t-form-grid t-form-grid--wide">
                    <x-admin::attributes
                        :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                            ['code', 'NOTIN', ['organization_id']],
                            'entity_type' => 'persons',
                        ])"
                        :custom-validations="[
                            'name' => [
                                'min:2',
                                'max:100',
                            ],
                            'job_title' => [
                                'max:100',
                            ],
                        ]"
                    />
                </div>

                <v-organization></v-organization>

                {!! view_render_event('admin.persons.create.form_controls.after') !!}
            </section>
        </div>
    </x-admin::form>

    {!! view_render_event('admin.persons.create.form.after') !!}

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-organization-template"
        >
            <div>
                <x-admin::attributes
                    :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                        ['code', 'IN', ['organization_id']],
                        'entity_type' => 'persons',
                    ])"
                />

                <template v-if="organizationName">
                    <x-admin::form.control-group.control
                        type="hidden"
                        name="organization_name"
                        v-model="organizationName"
                    />
                </template>
            </div>
        </script>

        <script type="module">
            app.component('v-organization', {
                template: '#v-organization-template',

                data() {
                    return {
                        organizationName: null,
                    };
                },

                methods: {
                    handleLookupAdded(event) {
                        this.organizationName = event?.name || null;
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
