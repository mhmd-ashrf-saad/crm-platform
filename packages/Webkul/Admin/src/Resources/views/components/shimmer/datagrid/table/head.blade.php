@props(['isMultiRow' => false])

<div class="t-datagrid__row t-datagrid__head t-datagrid__skeleton-row">
    <span class="t-shimmer t-datagrid__skeleton-box"></span>

    @if (! $isMultiRow)
        @for ($i = 0; $i < 5; $i++)
            <span class="t-shimmer t-datagrid__skeleton-bar"></span>
        @endfor
    @else
        @for ($i = 0; $i < 2; $i++)
            <span class="t-shimmer t-datagrid__skeleton-bar"></span>
        @endfor
    @endif
</div>
