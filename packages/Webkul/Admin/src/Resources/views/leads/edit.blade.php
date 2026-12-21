<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.leads.edit.title')
    </x-slot>

    @php
        $contactBinding = json_encode($lead->person, JSON_UNESCAPED_UNICODE);
        $productsBinding = json_encode($lead->products->toArray(), JSON_UNESCAPED_UNICODE);
    @endphp

    {!! view_render_event('admin.leads.edit.form_controls.before', ['lead' => $lead]) !!}

    <x-admin::form
        :action="route('admin.leads.update', $lead->id)"
        method="PUT"
        enctype="multipart/form-data"
    >
        <div class="t-form-page">
            <header class="t-page-header t-page-header--sticky">
                <div class="t-page-header__copy">
                    <x-admin::breadcrumbs
                        name="leads.edit"
                        :entity="$lead"
                    />

                    <h1 class="t-page-header__title">@lang('admin::app.leads.edit.title')</h1>
                </div>

                <div class="t-page-header__actions">
                    {!! view_render_event('admin.leads.edit.save_button.before', ['lead' => $lead]) !!}

                    {!! view_render_event('admin.leads.edit.form_buttons.before') !!}

                    <button
                        type="submit"
                        class="t-btn t-btn--primary"
                    >
                        @lang('admin::app.leads.edit.save-btn')
                    </button>

                    {!! view_render_event('admin.leads.edit.form_buttons.after') !!}

                    {!! view_render_event('admin.leads.edit.save_button.after', ['lead' => $lead]) !!}
                </div>
            </header>

            <input type="hidden" id="lead_pipeline_stage_id" name="lead_pipeline_stage_id" value="{{ $lead->lead_pipeline_stage_id }}" />

            <nav class="t-form-card__tabs" aria-label="@lang('admin::app.leads.edit.title')" data-form-tabs>
                {!! view_render_event('admin.leads.edit.tabs.before', ['lead' => $lead]) !!}

                <a href="#lead-details" class="t-form-card__tab t-form-card__tab--active" data-tab-target="lead-details">
                    @lang('admin::app.leads.edit.details')
                </a>

                <a href="#contact-person" class="t-form-card__tab" data-tab-target="contact-person">
                    @lang('admin::app.leads.edit.contact-person')
                </a>

                <a href="#products" class="t-form-card__tab" data-tab-target="products">
                    @lang('admin::app.leads.edit.products')
                </a>

                {!! view_render_event('admin.leads.edit.tabs.after', ['lead' => $lead]) !!}
            </nav>

            <section class="t-form-card t-form-section" id="lead-details">
                {!! view_render_event('admin.leads.edit.lead_details.before', ['lead' => $lead]) !!}

                <div class="t-form-section__header">
                    <h2 class="t-form-section__title">@lang('admin::app.leads.edit.details')</h2>
                    <p class="t-form-section__description">@lang('admin::app.leads.edit.details-info')</p>
                </div>

                {!! view_render_event('admin.leads.edit.lead_details.attributes.before', ['lead' => $lead]) !!}

                <div class="t-form-grid t-form-grid--wide">
                    <x-admin::attributes
                        :custom-attributes="$attributes"
                        :custom-validations="[
                            'expected_close_date' => [
                                'date_format:yyyy-MM-dd',
                                'after:' .  \Carbon\Carbon::yesterday()->format('Y-m-d')
                            ],
                        ]"
                        :entity="$lead"
                    />
                </div>

                {!! view_render_event('admin.leads.edit.lead_details.attributes.after', ['lead' => $lead]) !!}

                {!! view_render_event('admin.leads.edit.lead_details.after', ['lead' => $lead]) !!}
            </section>

            <section class="t-form-card t-form-section" id="contact-person">
                {!! view_render_event('admin.leads.edit.contact_person.before', ['lead' => $lead]) !!}

                <div class="t-form-section__header">
                    <h2 class="t-form-section__title">@lang('admin::app.leads.edit.contact-person')</h2>
                    <p class="t-form-section__description">@lang('admin::app.leads.edit.contact-info')</p>
                </div>

                @include('admin::leads.common.contact')

                {!! view_render_event('admin.leads.edit.contact_person.after', ['lead' => $lead]) !!}
            </section>

            <section class="t-form-card t-form-section" id="products">
                {!! view_render_event('admin.leads.edit.contact_person.products.before', ['lead' => $lead]) !!}

                <div class="t-form-section__header">
                    <h2 class="t-form-section__title">@lang('admin::app.leads.edit.products')</h2>
                    <p class="t-form-section__description">@lang('admin::app.leads.edit.products-info')</p>
                </div>

                @include('admin::leads.common.products')

                {!! view_render_event('admin.leads.edit.contact_person.products.after', ['lead' => $lead]) !!}
            </section>

            {!! view_render_event('admin.leads.form_controls.after') !!}
        </div>
    </x-admin::form>

    {!! view_render_event('admin.leads.edit.form_controls.after', ['lead' => $lead]) !!}

    @pushOnce('styles')
        <style>
            html {
                scroll-behavior: smooth;
            }
        </style>
    @endPushOnce
</x-admin::layouts>
