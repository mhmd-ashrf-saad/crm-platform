{{--
    Global command search (slice 1b): header field, grouped result list and
    Ctrl/⌘ K palette. The admin.search.* endpoints and their payload shape are
    unchanged; the CommandMenu island consumes them as they are.
--}}
<x-sijilna-ui::island
    name="command-menu"
    :config="\Sijilna\Ui\Support\NavigationConfig::commandMenu('desktop')"
/>
