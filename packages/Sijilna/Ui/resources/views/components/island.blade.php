@props([
    'name',
    'config' => [],
    'assets' => false,
])

<div
    {{ $attributes->merge(['class' => 't-island-host']) }}
    data-sijilna-island="{{ $name }}"
    data-island-config="{{ json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}"
>
    <script type="application/json" data-island-config="{{ $name }}">{!! json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>

    {{ $slot ?? '' }}
</div>

@if ($assets)
    <x-sijilna-ui::assets />
@endif
