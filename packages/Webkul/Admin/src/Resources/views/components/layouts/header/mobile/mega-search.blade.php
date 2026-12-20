{{--
    Mobile command search trigger (slice 1b). Opens the same CommandMenu side
    sheet as the desktop shortcut; the AJAX endpoints and payload are unchanged.
--}}
<x-sijilna-ui::island
    name="command-menu-mobile"
    :config="\Sijilna\Ui\Support\NavigationConfig::commandMenu('mobile')"
/>
