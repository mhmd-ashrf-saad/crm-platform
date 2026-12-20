@props(['isMultiRow' => false])

@for ($i = 0; $i < 8; $i++)
    <div class="t-datagrid__row t-datagrid__skeleton-row">
        <span class="t-shimmer t-datagrid__skeleton-box"></span>

        @if (! $isMultiRow)
            @for ($j = 0; $j < 5; $j++)
                <span class="t-shimmer t-datagrid__skeleton-bar"></span>
            @endfor
        @else
            @for ($j = 0; $j < 2; $j++)
                <span class="t-shimmer t-datagrid__skeleton-bar"></span>
            @endfor
        @endif
    </div>
@endfor
