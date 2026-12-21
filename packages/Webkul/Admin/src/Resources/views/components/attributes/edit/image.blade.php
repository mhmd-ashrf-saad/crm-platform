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
            class="t-attribute-file__preview"
            aria-label="{{ $attribute->name }}"
        >
            <img
                src="{{ Storage::url($value) }}"
                alt="{{ $attribute->name }}"
                class="t-attribute-file__thumb"
            />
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
