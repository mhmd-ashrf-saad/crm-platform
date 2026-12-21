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
    <textarea
        id="{{ $attribute->code }}"
        name="{{ $attribute->code }}"
        rows="4"
        v-bind="field"
        class="t-textarea"
        :class="[errors.length ? 't-textarea--error' : '']"
        :aria-invalid="errors.length ? 'true' : undefined"
    ></textarea>
</v-field>
