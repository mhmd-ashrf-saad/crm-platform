@props([
    'name' => null,
    'controlName' => '',
])

<v-error-message
    {{ $attributes }}
    name="{{ $name ?? $controlName }}"
    v-slot="{ message }"
>
    <p
        {{ $attributes->merge(['class' => 't-form-field__error']) }}
        v-text="message"
    >
    </p>
</v-error-message>
