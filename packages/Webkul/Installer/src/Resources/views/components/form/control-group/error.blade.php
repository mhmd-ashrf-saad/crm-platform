@props(['controlName' => ''])

@if (! empty($controlName))
    <v-error-message
        name="{{ $controlName }}"
        {{ $attributes }}
        v-slot="{ message }"
    >
        <p {{ $attributes->merge(['class' => 't-field__error']) }}>
            @{{ message }}
        </p>
    </v-error-message>
@endif
