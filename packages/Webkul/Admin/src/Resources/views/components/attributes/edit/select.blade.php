@props([
    'attribute',
    'value' => null,
    'validations' => '',
])

@php
    $selectedOption = old($attribute->code) ?? $value;
@endphp

<v-field
    v-slot="{ field, errors }"
    name="{{ $attribute->code }}"
    value="{{ $selectedOption }}"
    rules="{{ $validations }}"
>
    <select
        id="{{ $attribute->code }}"
        name="{{ $attribute->code }}"
        v-bind="field"
        class="t-select"
        :class="[errors.length ? 't-select--error' : '']"
        :aria-invalid="errors.length ? 'true' : undefined"
    >
        <option value="">@lang('admin::app.common.custom-attributes.select')</option>

        @foreach ($options as $option)
            <option
                value="{{ $option->id }}"
                @selected((string) $selectedOption === (string) $option->id)
            >
                {{ $option->name }}
            </option>
        @endforeach
    </select>
</v-field>
