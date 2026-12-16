<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;
use Webkul\Installer\Database\Seeders\DatabaseSeeder as InstallerSeeder;

uses(DatabaseTransactions::class);

/**
 * The public-demo reset (crm-6qf) must be safe in both directions: it must
 * rebuild a demo instance to the documented fixture state, and it must refuse
 * to run at all on an instance that is not a declared demo or whose mailer can
 * deliver off the instance. The helpers mirror DemoSeederTest's (installer
 * reference data, a credentials path the suite owns) but are defined here so
 * this file also runs alone: Pest does not load a sibling test file when one
 * file is named on the command line.
 */
function demoResetCredentialsPath(): string
{
    static $path;

    return $path ??= storage_path('framework/testing/demo-reset-credentials-'.Str::random(12).'.txt');
}

function seedDemoResetReferenceData(): void
{
    config(['app.locale' => 'en']);

    $exitCode = Artisan::call('db:seed', [
        '--class' => InstallerSeeder::class,
        '--force' => true,
    ]);

    expect($exitCode)->toBe(0, 'The installer reference-data seeder failed: '.Artisan::output());
}

beforeEach(function () {
    $_ENV['DEMO_SEED_CREDENTIALS_PATH'] = demoResetCredentialsPath();
    $_SERVER['DEMO_SEED_CREDENTIALS_PATH'] = demoResetCredentialsPath();

    seedDemoResetReferenceData();
});

afterEach(function () {
    unset($_ENV['DEMO_SEED_CREDENTIALS_PATH'], $_SERVER['DEMO_SEED_CREDENTIALS_PATH']);

    $path = demoResetCredentialsPath();

    if (file_exists($path)) {
        unlink($path);
    }
});

it('refuses to run on an instance not declared a demo, and wipes nothing', function () {
    config(['sijilna.demo_instance' => false, 'mail.default' => 'log']);

    $exitCode = Artisan::call('sijilna:demo-reset');

    expect($exitCode)->toBe(1)
        ->and(Artisan::output())->toContain('SIJILNA_DEMO_INSTANCE=true')
        ->and(DB::table('leads')->count())->toBe(0);
});

it('refuses to run when the configured mailer can send outbound mail', function () {
    config(['sijilna.demo_instance' => true, 'mail.default' => 'smtp']);

    $exitCode = Artisan::call('sijilna:demo-reset', ['--dry-run' => true]);

    expect($exitCode)->toBe(1)
        ->and(Artisan::output())->toContain('can send outbound mail')
        ->and(DB::table('leads')->count())->toBe(0);
});

it('judges the mailer by its transport, not its name', function () {
    config(['sijilna.demo_instance' => true, 'mail.default' => 'log']);
    config(['mail.mailers.log.transport' => 'smtp']);

    $exitCode = Artisan::call('sijilna:demo-reset', ['--dry-run' => true]);

    expect($exitCode)->toBe(1)
        ->and(Artisan::output())->toContain('can send outbound mail');
});

it('passes a dry run under a non-delivering mailer without seeding', function () {
    config(['sijilna.demo_instance' => true, 'mail.default' => 'log']);

    $exitCode = Artisan::call('sijilna:demo-reset', ['--dry-run' => true]);

    expect($exitCode)->toBe(0)
        ->and(Artisan::output())->toContain('Demo guards pass')
        ->and(DB::table('leads')->count())->toBe(0);
});

it('returns a mutated demo instance to the documented fixture state', function () {
    config(['sijilna.demo_instance' => true, 'mail.default' => 'log']);

    expect(Artisan::call('sijilna:demo-reset'))->toBe(0, Artisan::output());

    // A visitor's afternoon: rename a lead, add a person, rotate a password.
    DB::table('leads')->orderBy('id')->limit(1)->update(['title' => 'VISITOR MUTATION']);
    DB::table('persons')->insert([
        'name' => 'Visitor Junk',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('users')->where('email', 'manager@sijilna.demo')
        ->update(['password' => Hash::make('visitor-chosen-password')]);

    expect(Artisan::call('sijilna:demo-reset'))->toBe(0, Artisan::output())
        ->and(DB::table('organizations')->count())->toBe(8)
        ->and(DB::table('persons')->count())->toBe(19)
        ->and(DB::table('products')->count())->toBe(12)
        ->and(DB::table('leads')->count())->toBe(27)
        ->and(DB::table('quotes')->count())->toBe(10)
        ->and(DB::table('leads')->where('title', 'VISITOR MUTATION')->count())->toBe(0)
        ->and(DB::table('persons')->where('name', 'Visitor Junk')->count())->toBe(0)
        ->and(DB::table('users')->where('email', 'like', '%@sijilna.demo')->count())->toBe(3);

    // The visitor-chosen password is gone; the reset's generated one is on file.
    $hash = DB::table('users')->where('email', 'manager@sijilna.demo')->value('password');

    expect(Hash::check('visitor-chosen-password', $hash))->toBeFalse();
});

it('registers the scheduled reset with the scheduler', function () {
    $commands = collect(Schedule::events())
        ->map(fn (Event $event) => $event->command)
        ->filter()
        ->implode(' ');

    expect($commands)->toContain('sijilna:demo-reset')
        ->and(Str::contains($commands, 'demo-reset'))->toBeTrue();
});
