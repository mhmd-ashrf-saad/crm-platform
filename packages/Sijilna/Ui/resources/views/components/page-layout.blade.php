@props([])

<div {{ $attributes->merge(['class' => 't-page-layout', 'data-testid' => 'page-layout']) }}>
    {{ $slot }}
</div>
