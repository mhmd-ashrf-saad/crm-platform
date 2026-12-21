@props(['color' => 'currentColor'])

<span
    role="status"
    aria-hidden="true"
    {{ $attributes->merge(['class' => 't-spinner']) }}
></span>
