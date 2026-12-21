<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.leads.create.title')
    </x-slot>

    {!! view_render_event('admin.leads.create.form.before') !!}

    <x-admin::form
        :action="route('admin.leads.store')"
        enctype="multipart/form-data"
    >
        <div class="t-form-page">
            <header class="t-page-header t-page-header--sticky">
                <div class="t-page-header__copy">
                    <x-admin::breadcrumbs name="leads.create" />

                    <h1 class="t-page-header__title">@lang('admin::app.leads.create.title')</h1>
                </div>

                {!! view_render_event('admin.leads.create.save_button.before') !!}

                <div class="t-page-header__actions">
                    <a
                        href="{{ route('admin.leads.index') }}"
                        class="t-btn t-btn--tertiary"
                    >
                        @lang('admin::app.configuration.index.back')
                    </a>

                    {!! view_render_event('admin.leads.create.form_buttons.before') !!}

                    <button
                        type="submit"
                        class="t-btn t-btn--primary"
                    >
                        @lang('admin::app.leads.create.save-btn')
                    </button>

                    {!! view_render_event('admin.leads.create.form_buttons.after') !!}
                </div>

                {!! view_render_event('admin.leads.create.save_button.after') !!}
            </header>

            @if (request('stage_id'))
                <input
                    type="hidden"
                    id="lead_pipeline_stage_id"
                    name="lead_pipeline_stage_id"
                    value="{{ request('stage_id') }}"
                />
            @endif

            @if (request('pipeline_id'))
                <input
                    type="hidden"
                    id="lead_pipeline_id"
                    name="lead_pipeline_id"
                    value="{{ request('pipeline_id') }}"
                />
            @endif

            <nav class="t-form-card__tabs" aria-label="@lang('admin::app.leads.create.title')" data-form-tabs>
                {!! view_render_event('admin.leads.create.tabs.before') !!}

                <a href="#lead-details" class="t-form-card__tab t-form-card__tab--active" data-tab-target="lead-details">
                    @lang('admin::app.leads.create.details')
                </a>

                <a href="#contact-person" class="t-form-card__tab" data-tab-target="contact-person">
                    @lang('admin::app.leads.create.contact-person')
                </a>

                <a href="#products" class="t-form-card__tab" data-tab-target="products">
                    @lang('admin::app.leads.create.products')
                </a>

                {!! view_render_event('admin.leads.create.tabs.after') !!}
            </nav>

            {!! view_render_event('admin.leads.edit.form_controls.before') !!}

            <section class="t-form-card t-form-section" id="lead-details">
                {!! view_render_event('admin.leads.create.details.before') !!}

                <div class="t-form-section__header">
                    <h2 class="t-form-section__title">@lang('admin::app.leads.create.details')</h2>
                    <p class="t-form-section__description">@lang('admin::app.leads.create.details-info')</p>
                </div>

                {!! view_render_event('admin.leads.create.details.attributes.before') !!}

                <div class="t-form-grid t-form-grid--wide">
                    <x-admin::attributes
                        :custom-attributes="$attributes"
                        :custom-validations="[
                            'expected_close_date' => [
                                'date_format:yyyy-MM-dd',
                                'after:' .  \Carbon\Carbon::yesterday()->format('Y-m-d')
                            ],
                        ]"
                    />
                </div>

                {!! view_render_event('admin.leads.create.details.attributes.after') !!}

                {!! view_render_event('admin.leads.create.details.after') !!}
            </section>

            <section class="t-form-card t-form-section" id="contact-person">
                {!! view_render_event('admin.leads.create.contact_person.before') !!}

                <div class="t-form-section__header">
                    <h2 class="t-form-section__title">@lang('admin::app.leads.create.contact-person')</h2>
                    <p class="t-form-section__description">@lang('admin::app.leads.create.contact-info')</p>
                </div>

                @include('admin::leads.common.contact')

                {!! view_render_event('admin.leads.create.contact_person.after') !!}
            </section>

            <section class="t-form-card t-form-section" id="products">
                {!! view_render_event('admin.leads.create.products.form_controls.before') !!}

                <div class="t-form-section__header">
                    <h2 class="t-form-section__title">@lang('admin::app.leads.create.products')</h2>
                    <p class="t-form-section__description">@lang('admin::app.leads.create.products-info')</p>
                </div>

                @include('admin::leads.common.products')

                {!! view_render_event('admin.leads.create.products.form_controls.after') !!}
            </section>

            {!! view_render_event('admin.leads.form_controls.after') !!}
        </div>
    </x-admin::form>

    {!! view_render_event('admin.leads.create.form.after') !!}

    @pushOnce('styles')
        <style>
            html {
                scroll-behavior: smooth;
            }
        </style>
    @endPushOnce
</x-admin::layouts>
