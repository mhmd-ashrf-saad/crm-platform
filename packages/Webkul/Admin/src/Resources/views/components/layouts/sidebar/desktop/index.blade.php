@props([
    'config' => [],
])

{!! view_render_event('admin.layout.sidebar.toggle.before') !!}

<x-sijilna-ui::island
    name="navigation-drawer"
    :config="$config"
/>

{!! view_render_event('admin.layout.sidebar.toggle.after') !!}
