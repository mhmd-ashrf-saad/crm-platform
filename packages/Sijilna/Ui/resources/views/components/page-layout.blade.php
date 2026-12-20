@props([])

<div {{ $attributes->merge(['class' => 't-page-layout']) }}>
    {{ $slot }}
</div>
