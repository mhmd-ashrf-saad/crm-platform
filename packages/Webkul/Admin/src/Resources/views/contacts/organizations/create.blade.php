<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        @lang('admin::app.contacts.organizations.create.title')
    </x-slot>

    {!! view_render_event('admin.organizations.create.form.before') !!}

    <x-admin::form
        :action="route('admin.contacts.organizations.store')"
        method="POST"
    >
        <div class="t-form-page">
            <header class="t-page-header t-page-header--sticky">
                <div class="t-page-header__copy">
                    {!! view_render_event('admin.organizations.create.breadcrumbs.before') !!}

                    <!-- Breadcrumbs -->
                    <x-admin::breadcrumbs name="contacts.organizations.create" />

                    {!! view_render_event('admin.organizations.create.breadcrumbs.before') !!}

                    <h1 class="t-page-header__title">
                        @lang('admin::app.contacts.organizations.create.title')
                    </h1>
                </div>

                <div class="t-page-header__actions">
                    <!--
                        Back button. Same control, key and placement as the one on the configuration
                        form page (configuration/edit.blade.php): a transparent anchor ahead of the
                        primary button, so a create form opened by mistake can be left without saving.
                    -->
                    <a
                        href="{{ route('admin.contacts.organizations.index') }}"
                        class="t-btn t-btn--tertiary"
                    >
                        @lang('admin::app.configuration.index.back')
                    </a>

                    {!! view_render_event('admin.organizations.create.save_buttons.before') !!}

                    <button
                        type="submit"
                        class="t-btn t-btn--primary"
                    >
                        @lang('admin::app.contacts.organizations.create.save-btn')
                    </button>

                    {!! view_render_event('admin.organizations.create.save_buttons.before') !!}
                </div>
            </header>

            <section class="t-form-card t-form-section">
                {!! view_render_event('admin.contacts.organizations.create.form_controls.before') !!}

                <div class="t-form-grid t-form-grid--wide">
                    <x-admin::attributes
                        :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                            'entity_type' => 'organizations',
                        ])"
                        :custom-validations="[
                            'name' => [
                                'max:100',
                            ],
                            'address' => [
                                'max:100',
                            ],
                            'postcode' => [
                                'postcode',
                            ],
                        ]"
                        :can-add-new="false"
                    />
                </div>

                {!! view_render_event('admin.organizations.edit.form_controls.after') !!}
            </section>
        </div>
    </x-admin::form>

    {!! view_render_event('admin.organizations.create.form.after') !!}
</x-admin::layouts>
