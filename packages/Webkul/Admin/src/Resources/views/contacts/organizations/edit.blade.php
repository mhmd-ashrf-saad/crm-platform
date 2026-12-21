<x-admin::layouts>
    <!-- Page Title -->
    <x-slot:title>
        @lang('admin::app.contacts.organizations.edit.title')
    </x-slot>

    {!! view_render_event('admin.organizations.edit.form.before') !!}

    <x-admin::form
        :action="route('admin.contacts.organizations.update', $organization->id)"
        method="PUT"
    >
        <div class="t-form-page">
            <header class="t-page-header t-page-header--sticky">
                <div class="t-page-header__copy">
                    {!! view_render_event('admin.organizations.edit.breadcrumbs.before', ['organization' => $organization]) !!}

                    <x-admin::breadcrumbs
                        name="contacts.organizations.edit"
                        :entity="$organization"
                    />

                    {!! view_render_event('admin.organizations.edit.breadcrumbs.before', ['organization' => $organization]) !!}

                    <h1 class="t-page-header__title">
                        @lang('admin::app.contacts.organizations.edit.title')
                    </h1>
                </div>

                <div class="t-page-header__actions">
                    {!! view_render_event('admin.organizations.edit.save_button.before', ['organization' => $organization]) !!}

                    <button
                        type="submit"
                        class="t-btn t-btn--primary"
                    >
                        @lang('admin::app.contacts.organizations.edit.save-btn')
                    </button>

                    {!! view_render_event('admin.organizations.edit.save_button.after', ['organization' => $organization]) !!}
                </div>
            </header>

            <section class="t-form-card t-form-section">
                {!! view_render_event('admin.contacts.organizations.edit.form_controls.before') !!}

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
                        :entity="$organization"
                        :can-add-new="false"
                    />
                </div>

                {!! view_render_event('admin.contacts.organizations.edit.form_controls.after') !!}
            </section>
        </div>
    </x-admin::form>

    {!! view_render_event('admin.organizations.edit.form.after') !!}
</x-admin::layouts>
