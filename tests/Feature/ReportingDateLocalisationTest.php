<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Webkul\Admin\Helpers\Dashboard;
use Webkul\Admin\Helpers\Reporting\AbstractReporting;

uses(DatabaseTransactions::class);

function reportingIntervalLabels(string $locale): array
{
    app()->setLocale($locale);

    $reporting = new class extends AbstractReporting {};

    $start = Carbon::parse('2026-01-01');
    $end = Carbon::parse('2026-12-31');

    return [
        'months' => $reporting->getMonthsInterval($start, $end)[0],
        'weeks' => $reporting->getWeeksInterval($start, $end)[0],
        'days' => $reporting->getDaysInterval($start, Carbon::parse('2026-01-02'))[0],
    ];
}

it('prints interval labels in the active locale', function () {
    $ar = reportingIntervalLabels('ar');

    expect($ar['months']['start'])->toContain('يناير')
        ->and($ar['weeks']['start'])->toContain('يناير')
        ->and($ar['days']['start'])->toContain('يناير');

    $en = reportingIntervalLabels('en');

    expect($en['months']['start'])->toContain('Jan')
        ->and($en['weeks']['start'])->toContain('Jan')
        ->and($en['days']['start'])->toContain('Jan');
});

it('localises the dashboard date range label', function () {
    securityTestPipeline();

    app()->setLocale('ar');

    $range = app(Dashboard::class)->getDateRange();

    expect($range)->not->toMatch('/[A-Z][a-z]{2}/');
});

it('keeps the English dashboard date range unchanged', function () {
    securityTestPipeline();

    app()->setLocale('en');

    expect(app(Dashboard::class)->getDateRange())->toMatch('/^\d{2} [A-Z][a-z]{2}( \d{4})? - \d{2} [A-Z][a-z]{2}( \d{4})?$/');
});
