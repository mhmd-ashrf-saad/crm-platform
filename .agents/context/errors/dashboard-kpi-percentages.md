<!-- Context: errors/dashboard-kpi-percentages.md | Priority: high | Version: 1.0 | Updated: 2026-12-04 -->

# Dashboard KPI percentages read 100% or −100%

## Symptom

Every card on `/admin/dashboard` shows `100%`, including "lost revenue 100% ↑",
and the page looks like a broken calculation. Or every money card reads `−100%`
while a funnel chart beside it clearly has data.

## Cause

`AbstractReporting::getPercentageChange($previous, $current)`
(`packages/Webkul/Admin/src/Helpers/Reporting/AbstractReporting.php`) is:

```php
if (! $previous) {
    return $current ? 100 : 0;
}
return ($current - $previous) / $previous * 100;
```

A `0` baseline is rendered as `100`, and a `0` current against a real previous as
`−100`. Neither is an error: the code has no way to express "no baseline".

Every KPI compares its window against the **equal-length period immediately
before it** — `setLastStartDate()` computes `startDate - diffInDays(start, end)`
and `setLastEndDate()` returns `startDate` — so the artefacts depend entirely on
where the dataset sits relative to now:

- **Window whose comparison period predates the dataset** → `previous = 0` →
  every card reads `100%`.
- **Window that contains the data but whose comparison period ends before it** →
  `current = 0` → `−100%`.
- **The boundary day is counted in both windows.** Both sides use
  `whereBetween`, and `lastEndDate == startDate`, so a row created exactly on the
  boundary day contributes to `previous` *and* `current`. A window sized on a
  fixture boundary therefore shows a real `previous` that already contains part of
  `current`.

Note which column each family reads: the money cards
(`getTotalWonLeadValue()` / `getTotalLostLeadValue()`) filter on
`leads.created_at`, while the volume charts (`getTotalWonLeadsOverTime()` and
friends) filter on `closed_at`. A deal can be absent from the revenue card and
present in the funnel for the same window.

## Check

Read the endpoints, not the page. Authenticated:

```bash
curl -s -b cookies.txt 'http://127.0.0.1:8000/admin/dashboard/stats?type=over-all'
curl -s -b cookies.txt 'http://127.0.0.1:8000/admin/dashboard/stats?type=revenue-stats'
```

Each KPI is `{previous, current, formatted_total, progress}`. `progress` is the
number the card renders, and the card renders `Math.abs(progress.toFixed(2))`
with the sign carried only by an up or down arrow icon — so `100` and `−100`
both read `100%`, and only the arrow distinguishes "grew" from "lost revenue up
100%". `previous: 0` beside a non-zero `current` is the whole explanation.

`start` and `end` are read from the request (`request()->date('start')`), so any
window can be reproduced without changing configuration:

```bash
… '?type=revenue-stats&start=2026-10-05&end=2026-12-04'
```

**The dashboard HTML never carries the figures.** The cards are Vue components
that fetch these endpoints after load, and the empty-state strings
(`لا توجد بيانات متاحة`) live in the components' inert
`<script type="text/x-template">` blocks — present in the markup whether or not
there is data. Grepping the page source for numbers or for "no data" text
produces a false conclusion; use the endpoints or a browser.

## Window configuration

`general.settings.dashboard.date_range`
(`packages/Webkul/Admin/src/Config/core_config.php`) accepts exactly:

| Value | Start date |
| ----- | ---------- |
| `1_month` (default) | `now()->subMonthNoOverflow()` |
| `3_months` | `now()->subMonthsNoOverflow(3)` |
| `9_months` | `now()->subMonthsNoOverflow(9)` |
| `1_year` | `now()->subYear()` |
| `2_years` | `now()->subYears(2)` |
| `custom` | `now()->subDays(custom_days)` |

There is no two-month preset. `custom` pairs with
`general.settings.dashboard.custom_days` (integer, default `30`, falling back to
`FALLBACK_RANGE_IN_DAYS = 30` when missing or non-positive). Writing an unlisted
value such as `2_months` into `core_config` resolves to the `default` arm — one
month — while the settings control has no option to select, so the value cannot
be rendered back as what it says.

## Related

- Which window the demo dataset can honestly populate → [../operations/demo-dataset.md](../operations/demo-dataset.md)
- Reporting helpers and the dashboard controller →
  `packages/Webkul/Admin/src/Helpers/Dashboard.php`,
  `packages/Webkul/Admin/src/Http/Controllers/DashboardController.php`
