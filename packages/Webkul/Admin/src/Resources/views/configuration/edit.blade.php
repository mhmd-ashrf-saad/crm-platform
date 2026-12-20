@php
    $activeConfiguration = system_config()->getActiveConfigurationItem();

    $name = $activeConfiguration->getName();
@endphp

<x-admin::layouts>
    <x-slot:title>
        {{ strip_tags($name) }}
    </x-slot>

    {!! view_render_event('admin.configuration.edit.form_controls.before') !!}

    <div class="t-settings-page">
        <x-admin::form
            action=""
            enctype="multipart/form-data"
        >
            <x-admin::breadcrumbs name="configuration" />

            <div class="t-save-bar">
                <div class="t-save-bar__leading">
                    <h1 class="t-page-header__title">{{ $name }}</h1>
                </div>

                <div class="t-save-bar__actions">
                    {!! view_render_event('admin.configuration.edit.back_button.before') !!}

                    <a href="{{ route('admin.configuration.index') }}" class="t-btn t-btn--tertiary">
                        @lang('admin::app.configuration.index.back')
                    </a>

                    {!! view_render_event('admin.configuration.edit.back_button.after') !!}

                    {!! view_render_event('admin.configuration.edit.save_button.before') !!}

                    <button type="submit" class="t-btn t-btn--primary">
                        @lang('admin::app.configuration.index.save-btn')
                    </button>

                    {!! view_render_event('admin.configuration.edit.save_button.after') !!}
                </div>
            </div>

            <div class="t-settings-layout" style="margin-block-start: var(--t-spacing-4)">
                <nav class="t-tabs t-tabs--vertical" aria-label="{{ strip_tags($name) }}">
                    @foreach ($activeConfiguration->getChildren() as $index => $child)
                        <a class="t-tabs__tab" href="#configuration-section-{{ $index }}">
                            <span class="t-tabs__label">{{ $child->getName() }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="t-settings-page">
                    @foreach ($activeConfiguration->getChildren() as $index => $child)
                        <section class="t-section" id="configuration-section-{{ $index }}">
                            <header class="t-section__header">
                                <div class="t-section__copy">
                                    <h2 class="t-section__title">{{ $child->getName() }}</h2>
                                    <p class="t-section__description">{!! $child->getInfo() !!}</p>
                                </div>
                            </header>

                            <div class="t-section__body">
                                {!! view_render_event('admin.configuration.edit.form_controls.before') !!}

                                @foreach ($child->getFields() as $field)
                                    @if (
                                        $field->getType() == 'blade'
                                        && view()->exists($path = $field->getPath())
                                    )
                                        {!! view($path, compact('field', 'child'))->render() !!}
                                    @else
                                        @include ('admin::configuration.field-type')
                                    @endif
                                @endforeach

                                {!! view_render_event('admin.configuration.edit.form_controls.after') !!}
                            </div>
                        </section>
                    @endforeach
                </div>
            </div>
        </x-admin::form>
    </div>

    {!! view_render_event('admin.configuration.edit.form_controls.after') !!}
</x-admin::layouts>
