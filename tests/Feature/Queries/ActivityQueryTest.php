<?php

use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Activity\Models\Activity;
use Webkul\Activity\Queries\CalendarActivityQuery;

uses(DatabaseTransactions::class);

function calendarQueryActivity(string $type, bool $done, CarbonInterface $start): Activity
{
    return Activity::create([
        'title' => 'Calendar Query '.uniqid(),
        'type' => $type,
        'schedule_from' => $start,
        'schedule_to' => $start->copy()->addHour(),
        'is_done' => $done ? 1 : 0,
        'user_id' => getDefaultAdmin()->id,
    ]);
}

it('returns scheduled activities in range with their done class', function () {
    $this->actingAs(getDefaultAdmin(), 'user');

    $rangeStart = now()->addDay()->startOfDay();
    $rangeEnd = now()->addDays(2)->endOfDay();

    $doneCall = calendarQueryActivity('call', true, now()->addDay()->setTime(10, 0));
    $openMeeting = calendarQueryActivity('meeting', false, now()->addDay()->setTime(12, 0));
    $note = calendarQueryActivity('note', false, now()->addDay()->setTime(13, 0));
    $outside = calendarQueryActivity('call', false, now()->addDays(5));

    $rows = app(CalendarActivityQuery::class)->forRange([$rangeStart, $rangeEnd])->keyBy('id');

    expect($rows->has($doneCall->id))->toBeTrue()
        ->and($rows->has($openMeeting->id))->toBeTrue()
        ->and($rows->has($note->id))->toBeFalse()
        ->and($rows->has($outside->id))->toBeFalse()
        ->and($rows[$doneCall->id]->class)->toBe('done')
        ->and($rows[$openMeeting->id]->class)->toBe('');
});
