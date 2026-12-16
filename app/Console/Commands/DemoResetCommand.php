<?php

namespace App\Console\Commands;

use Database\Seeders\Demo\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds a public demo instance from the seeded fixture dataset.
 *
 * The command is the scheduled half of the public demo (crm-6qf): a prospect
 * can type anything into the instance, and the next reset returns it to the
 * one documented state. Two guards run before anything is wiped, because a
 * misconfigured demo is worse than no demo:
 *
 *  - the instance must be declared a demo (`SIJILNA_DEMO_INSTANCE=true`),
 *    so the command can never wipe a client installation by accident; and
 *  - the configured default mailer must be one that cannot deliver off the
 *    instance (`log` or `array`), so the public instance can never be used
 *    to send mail to a third party.
 *
 * Both guards are checked on every run — including the scheduled one — so
 * editing `.env` back to a sending mailer stops the reset instead of letting
 * a sending instance keep presenting itself as the safe demo.
 */
class DemoResetCommand extends Command
{
    protected $signature = 'sijilna:demo-reset {--dry-run : Check the demo guards and report, without resetting}';

    protected $description = 'Rebuild the public demo instance from the seeded dataset (demo instances only, outbound mail disabled)';

    /**
     * The documented state a reset must return to: the §5 counts in
     * docs/ops/demo-dataset.md, read out of the database after the seed.
     */
    private const EXPECTED_COUNTS = [
        'organizations' => 8,
        'persons' => 19,
        'products' => 12,
        'leads' => 27,
        'quotes' => 10,
    ];

    private const EXPECTED_DEMO_USERS = 3;

    public function handle(): int
    {
        if (! config('sijilna.demo_instance')) {
            $this->error('sijilna:demo-reset refuses to run: this instance is not declared a demo. Set SIJILNA_DEMO_INSTANCE=true in .env on a demo instance only.');

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport");

        if ($transport === null || ! in_array($transport, config('sijilna.demo_mailers', []), true)) {
            $this->error("sijilna:demo-reset refuses to run: mailer [{$mailer}]".($transport ? " (transport [{$transport}])" : ' is not defined').' can send outbound mail. A public demo must use MAIL_MAILER=log (or array).');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info("Demo guards pass: demo instance declared, mailer [{$mailer}] (transport [{$transport}]) cannot deliver outbound mail. No reset was run.");

            return self::SUCCESS;
        }

        $exitCode = Artisan::call('db:seed', [
            '--class' => DemoSeeder::class,
            '--force' => true,
        ]);

        $this->line(Artisan::output());

        if ($exitCode !== 0) {
            $this->error('Demo reset failed: the demo seeder exited non-zero. The instance was not reported as reset.');

            return self::FAILURE;
        }

        foreach (self::EXPECTED_COUNTS as $table => $expected) {
            $actual = DB::table($table)->count();

            if ($actual !== $expected) {
                $this->error("Demo reset verification failed: [{$table}] holds {$actual} rows, expected {$expected} after a reset.");

                return self::FAILURE;
            }
        }

        $demoUsers = DB::table('users')
            ->where('email', 'like', '%@sijilna.demo')
            ->count();

        if ($demoUsers !== self::EXPECTED_DEMO_USERS) {
            $this->error("Demo reset verification failed: {$demoUsers} demo users, expected ".self::EXPECTED_DEMO_USERS.'.');

            return self::FAILURE;
        }

        $this->info('Demo reset complete: fixture dataset rebuilt and verified against the documented counts.');

        return self::SUCCESS;
    }
}
