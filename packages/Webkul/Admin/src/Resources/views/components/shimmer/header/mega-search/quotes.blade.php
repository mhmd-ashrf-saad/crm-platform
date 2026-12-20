@props(['rows' => 3])

@for ($i = 0; $i < ($rows ?? 3); $i++)
    <div class="t-command-menu__skeleton-row">
        <span class="t-command-menu__skeleton-icon t-shimmer"></span>

        <span class="t-command-menu__skeleton-copy">
            <span class="t-command-menu__skeleton-line t-command-menu__skeleton-line--title t-shimmer"></span>
            <span class="t-command-menu__skeleton-line t-command-menu__skeleton-line--subtitle t-shimmer"></span>
        </span>
    </div>
@endfor
