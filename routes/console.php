<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('inbound-emails:process')->everyFiveMinutes()->withoutOverlapping()->sentryMonitor();

// Public demo reset (crm-6qf): dormant unless the instance declares itself a
// demo. The `when` guard and the command's own refusal are both kept, so a
// client instance neither fires it nor could run it by hand.
$demoResetAt = (string) config('sijilna.demo_reset_at', '03:00');

if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $demoResetAt)) {
    $demoResetAt = '03:00';
}

Schedule::command('sijilna:demo-reset')
    ->dailyAt($demoResetAt)
    ->withoutOverlapping()
    ->when(fn () => (bool) config('sijilna.demo_instance'));
