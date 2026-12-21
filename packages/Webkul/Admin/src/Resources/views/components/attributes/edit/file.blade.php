@props([
    'attribute',
    'value' => null,
    'validations' => '',
])

<div class="t-attribute-file">
    @if ($value)
        <a
            href="{{ route('admin.settings.attributes.download', ['path' => $value]) }}"
            target="_blank"
            rel="noopener"
            class="t-icon-btn t-icon-btn--sm t-attribute-file__link"
            aria-label="@lang('admin::app.export.download')"
            title="@lang('admin::app.export.download')"
        >
            <svg class="t-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M12 3v12M7 10l5 5 5-5M4 20h16" />
            </svg>
        </a>
    @endif

    <v-field
        v-slot="{ field, errors, handleChange, handleBlur }"
        name="{{ $attribute->code }}"
        rules="{{ $validations }}"
    >
        <input
            type="file"
            id="{{ $attribute->code }}"
            v-bind="{ name: field.name }"
            class="t-input t-input--file"
            :class="[errors.length ? 't-input--error' : '']"
            :aria-invalid="errors.length ? 'true' : undefined"
            @change="handleChange"
            @blur="handleBlur"
        />
    </v-field>
</div>

@if ($value)
    <label class="t-check-option" for="{{ $attribute->code }}[delete]">
        <input
            type="checkbox"
            class="t-checkbox"
            id="{{ $attribute->code }}[delete]"
            name="{{ $attribute->code }}[delete]"
            value="1"
        />

        <span>@lang('admin::app.components.attributes.edit.delete')</span>
    </label>
@endif
