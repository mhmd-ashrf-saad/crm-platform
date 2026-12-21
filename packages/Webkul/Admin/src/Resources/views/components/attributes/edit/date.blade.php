@props([
    'attribute',
    'value' => null,
    'validations' => '',
])

@php
    if (! empty($value)) {
        if ($value instanceof \Carbon\Carbon) {
            $value = $value->format('Y-m-d');
        } elseif (is_string($value)) {
            $value = \Carbon\Carbon::parse($value)->format('Y-m-d');
        }
    }

    $value = old($attribute->code, $value);
@endphp

<v-field
    v-slot="{ field, errors }"
    name="{{ $attribute->code }}"
    value="{{ $value }}"
    rules="{{ $validations.'|regex:^\d{4}-\d{2}-\d{2}$' }}"
>
    <x-admin::flat-picker.date class="t-datepicker">
        <input
            type="text"
            id="{{ $attribute->code }}"
            name="{{ $attribute->code }}"
            dir="ltr"
            autocomplete="off"
            v-bind="field"
            class="t-input t-datepicker__input"
            :class="[errors.length ? 't-input--error' : '']"
            :aria-invalid="errors.length ? 'true' : undefined"
        />
    </x-admin::flat-picker.date>
</v-field>
