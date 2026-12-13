<?php

use Carbon\Carbon;
use Tests\TestCase;
use Webkul\Admin\Helpers\Reporting\Lead;

uses(TestCase::class);

function leadDateLabel(Carbon $date, string $period): string
{
    // Constructor hits the DB for the default pipeline; the label helper is pure, so skip it.
    $lead = (new ReflectionClass(Lead::class))->newInstanceWithoutConstructor();

    $method = new ReflectionMethod(Lead::class, 'formatDateForLabel');
    $method->setAccessible(true);

    return $method->invoke($lead, $date, $period);
}

it('pins en Core::formatDate output byte-identical to the old format() output', function () {
    app()->setLocale('en');

    $date = '2026-08-26 14:05:09';

    expect(core()->formatDate($date))
        ->toBe('26 Aug 2026 02:05 PM')
        ->toBe(Carbon::parse($date)->format('d M Y h:i A'))
        ->and(core()->formatDate($date, 'd M Y'))
        ->toBe('26 Aug 2026')
        ->toBe(Carbon::parse($date)->format('d M Y'))
        ->and(core()->formatDate($date, 'M d'))
        ->toBe('Aug 26')
        ->and(core()->formatDate($date, 'M Y'))
        ->toBe('Aug 2026');
});

it('pins ar Core::formatDate month and meridiem names with explicit and default formats', function () {
    app()->setLocale('ar');

    expect(core()->formatDate('2026-08-26 14:05:09', 'd M Y'))
        ->toBe('26 أغسطس 2026')
        ->not->toContain('Aug')
        ->and(core()->formatDate('2026-08-26 14:05:09'))
        ->toBe('26 أغسطس 2026 02:05 م')
        ->and(core()->formatDate('2026-01-15 09:30:00'))
        ->toBe('15 يناير 2026 09:30 ص')
        ->not->toContain('Jan');
});

it('falls back to the English string for a locale with no translation of its own', function () {
    app()->setLocale('xx');

    expect(core()->formatDate('2026-08-26 14:05:09'))
        ->toBe('26 Aug 2026 02:05 PM')
        ->not->toBe('')
        ->and(core()->formatDate('2026-08-26 14:05:09', 'd M Y'))
        ->toBe('26 Aug 2026');

    app()->setLocale('en');

    expect(core()->formatDate('2026-08-26 14:05:09'))->toBe('26 Aug 2026 02:05 PM');
});

it('pins Lead day, week and month labels in en', function () {
    app()->setLocale('en');

    $date = Carbon::parse('2026-08-26 14:05:09');

    expect(leadDateLabel($date->copy(), 'day'))->toBe('Aug 26')
        ->and(leadDateLabel($date->copy(), 'week'))->toBe('Week 35, 2026')
        ->and(leadDateLabel($date->copy(), 'month'))->toBe('Aug 2026');
});

it('pins Lead day, week and month labels in ar, keeping the Week N, Y shape', function () {
    app()->setLocale('ar');

    $date = Carbon::parse('2026-08-26 14:05:09');

    expect(leadDateLabel($date->copy(), 'day'))
        ->toBe('أغسطس 26')
        ->not->toContain('Aug')
        ->and(leadDateLabel($date->copy(), 'week'))
        ->toBe('الأسبوع 35، 2026')
        ->not->toContain('Week')
        ->and(leadDateLabel($date->copy(), 'month'))
        ->toBe('أغسطس 2026')
        ->not->toContain('Aug');
});

it('pins Lead week labels for a week bucket spanning a year boundary', function (string $date, string $en, string $ar) {
    app()->setLocale('en');

    expect(leadDateLabel(Carbon::parse($date), 'week'))->toBe($en);

    app()->setLocale('ar');

    expect(leadDateLabel(Carbon::parse($date), 'week'))->toBe($ar);
})->with([
    // ISO week 01 with the calendar year of its first day (2025-12-29).
    'week containing new year 2026' => ['2025-12-29 10:00:00', 'Week 01, 2025', 'الأسبوع 01، 2025'],
    // ISO week 53, but the calendar year printed is 2027.
    'january day in week 53' => ['2027-01-01 10:00:00', 'Week 53, 2027', 'الأسبوع 53، 2027'],
]);
