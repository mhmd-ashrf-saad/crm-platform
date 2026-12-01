<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Webkul\Admin\Helpers\Reporting\AbstractReporting;

uses(DatabaseTransactions::class);

// subMonth() overflows rather than clamping, so on a 31st the default window collapsed onto the current month.
function defaultStartDateOn(string $now): string
{
    Carbon::setTestNow(Carbon::parse($now));

    try {
        return (new class extends AbstractReporting {})->getDefaultStartDate()->toDateString();
    } finally {
        Carbon::setTestNow();
    }
}

it('resolves the default start date to the last month on a 31st', function (string $now, string $expected) {
    expect(defaultStartDateOn($now))->toBe($expected);
})->with([
    'October 31st' => ['2026-10-31', '2026-09-30'],
    'December 31st' => ['2026-12-31', '2026-11-30'],
    'March 31st' => ['2026-03-31', '2026-02-28'],
    'May 31st' => ['2026-05-31', '2026-04-30'],
    'July 31st' => ['2026-07-31', '2026-06-30'],
]);

it('leaves a day that does not overflow unchanged', function () {
    expect(defaultStartDateOn('2026-11-30'))->toBe('2026-10-30');
});
