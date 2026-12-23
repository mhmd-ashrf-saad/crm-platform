@props([
    'attribute',
    'value' => null,
    'validations' => '',
])

@php
    $selectedOption = old($attribute->code) ?: $value;
    $selectedOption = is_array($selectedOption) ? $selectedOption : explode(',', (string) $selectedOption);
    $selectedOption = array_map('strval', $selectedOption);
@endphp

<v-field
    as="select"
    v-slot="{ errors }"
    id="{{ $attribute->code }}"
    name="{{ $attribute->code }}[]"
    rules="{{ $validations }}"
    :model-value="{{ json_encode($selectedOption) }}"
    multiple
    class="t-select t-select--multiple"
    :class="[errors.length ? 't-select--error' : '']"
>
    @foreach ($options as $option)
        <option
            value="{{ $option->id }}"
            @selected(in_array((string) $option->id, $selectedOption, true))
        >
            {{ $option->name }}
        </option>
    @endforeach
</v-field>
