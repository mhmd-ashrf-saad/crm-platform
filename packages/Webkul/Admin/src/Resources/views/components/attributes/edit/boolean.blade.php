@props([
    'attribute',
    'value' => null,
])

@php
    $selectedOption = old($attribute->code) ?? $value;
@endphp

<input
    type="hidden"
    name="{{ $attribute->code }}"
    value="0"
/>

<label class="t-toggle">
    <input
        type="checkbox"
        role="switch"
        name="{{ $attribute->code }}"
        id="{{ $attribute->code }}"
        value="1"
        class="t-toggle__input"
        @checked((bool) $selectedOption)
    />

    <span class="t-toggle__track" aria-hidden="true">
        <span class="t-toggle__thumb"></span>
    </span>
</label>
