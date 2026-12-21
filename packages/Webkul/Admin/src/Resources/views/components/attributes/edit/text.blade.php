@props([
    'attribute',
    'value' => null,
    'validations' => '',
])

<v-field
    v-slot="{ field, errors }"
    name="{{ $attribute->code }}"
    value="{{ old($attribute->code) ?? $value }}"
    rules="{{ $validations }}"
>
    <input
        type="text"
        id="{{ $attribute->code }}"
        name="{{ $attribute->code }}"
        v-bind="field"
        class="t-input"
        :class="[errors.length ? 't-input--error' : '']"
        :aria-invalid="errors.length ? 'true' : undefined"
        autocomplete="off"
    />
</v-field>
