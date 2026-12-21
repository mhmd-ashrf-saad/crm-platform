@if ($currentActiveMenu = menu()->getCurrentActiveMenu('admin'))
    @if ($currentActiveMenu->haveChildren() && $currentActiveMenu->getChildren()->isNotEmpty())
        <nav class="t-top-bar" aria-label="{{ trans('admin::app.components.layouts.ui.navigation') }}">
            @foreach ($currentActiveMenu->getChildren() as $child)
                <a
                    href="{{ $child->getUrl() }}"
                    class="t-topbar__tab {{ $child->isActive() ? 't-topbar__tab--active' : '' }}"
                    @if ($child->isActive()) aria-current="page" @endif
                >
                    {{ $child->getName() }}
                </a>
            @endforeach
        </nav>
    @endif
@endif
