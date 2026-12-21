@props([
    'attribute',
    'value' => null,
    'validations' => '',
])

<v-field
    v-slot="{ field, errors }"
    name="{{ $attribute->code }}"
    value="{{ old($attribute->code) ?? $value }}"
    rules="{{ $validations.'|regex:^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$' }}"
>
    <x-admin::flat-picker.datetime class="t-datepicker">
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
    </x-admin::flat-picker.datetime>
</v-field>
