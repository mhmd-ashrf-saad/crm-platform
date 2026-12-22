<?php

use Carbon\Carbon;
use Tests\TestCase;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\Lead\Models\Stage;

uses(TestCase::class);

function leadRottenDaysModel(string $createdAt, int $rottenDays = 30, string $stageCode = 'new'): Lead
{
    $lead = new Lead;
    $lead->setDateFormat('Y-m-d H:i:s');
    $lead->setRawAttributes(['created_at' => $createdAt]);

    $stage = new Stage;
    $stage->code = $stageCode;

    $pipeline = new Pipeline;
    $pipeline->rotten_days = $rottenDays;

    $lead->setRelation('stage', $stage);
    $lead->setRelation('pipeline', $pipeline);

    return $lead;
}

afterEach(function () {
    Carbon::setTestNow();
});

it('returns an integer rotten-day count when the elapsed time has a fractional remainder', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-22 12:00:00'));

    $lead = leadRottenDaysModel('2026-10-01 09:30:00');

    expect($lead->rotten_days)->toBeInt()->toBe(52);
});

it('counts rotten days by calendar day rather than elapsed hours', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 01:30:00'));

    $lead = leadRottenDaysModel('2026-10-01 23:00:00');

    expect($lead->rotten_days)->toBeInt()->toBe(1);
});

it('returns zero for a lead that has not passed the pipeline rotten threshold', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-22 12:00:00'));

    $lead = leadRottenDaysModel('2026-12-20 10:00:00');

    expect($lead->rotten_days)->toBeInt()->toBe(0);
});
