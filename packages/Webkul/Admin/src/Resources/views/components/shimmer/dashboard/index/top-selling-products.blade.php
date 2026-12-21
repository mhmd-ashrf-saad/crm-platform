<div class="t-widget-card">
    <div class="t-widget-card__header">
        <span class="t-skeleton t-shimmer t-skeleton--title"></span>
    </div>

    <div class="t-widget-card__content">
        <div class="t-widget-table">
            @for ($i = 1; $i <= 5; $i++)
                <div class="t-skeleton-row">
                    <span class="t-skeleton t-shimmer t-skeleton--row"></span>
                    <span class="t-skeleton t-shimmer t-skeleton--row t-skeleton--short"></span>
                </div>
            @endfor
        </div>
    </div>
</div>
