<?php

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

it('logs one payload-free error when a database queue job fails', function () {
    config(['queue.default' => 'database']);

    Log::spy();

    $marker = 'secret-probe-'.uniqid();

    VisibilityProbeFailingJob::dispatch($marker);

    expect(Artisan::call('queue:work', [
        'connection' => 'database',
        '--once' => true,
        '--tries' => 1,
    ]))->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(1);

    $logged = [];

    Log::shouldHaveReceived('error')->withArgs(function ($message, $context = []) use (&$logged) {
        if ($message !== 'Queued job failed.') {
            return false;
        }

        $logged[] = [$message, $context];

        return true;
    })->once();

    expect($logged[0][0])->toBe('Queued job failed.')
        ->and($logged[0][1]['job'])->toBe(VisibilityProbeFailingJob::class)
        ->and($logged[0][1]['connection'])->toBe('database')
        ->and($logged[0][1]['queue'])->toBe('default')
        ->and($logged[0][1]['exception'])->toBe(RuntimeException::class)
        ->and($logged[0][1]['message'])->toContain('visibility probe failed')
        ->and(json_encode($logged))->not->toContain($marker);
});

it('lists failed queue jobs without payload data and exits non-zero while any exist', function () {
    expect(Artisan::call('sijilna:queue-failed'))->toBe(0);
    expect(Artisan::output())->toContain('No failed queue jobs.');

    $marker = 'payload-secret-'.uniqid();

    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode([
            'displayName' => 'Webkul\\DataTransfer\\Jobs\\Import\\ImportBatch',
            'data' => ['command' => $marker],
        ]),
        'exception' => "RuntimeException: boom\n".$marker,
        'failed_at' => now(),
    ]);

    expect(Artisan::call('sijilna:queue-failed'))->toBe(1);

    $output = Artisan::output();

    expect($output)->toContain('1 failed queue job(s) in [failed_jobs].')
        ->and($output)->toContain('Webkul\\DataTransfer\\Jobs\\Import\\ImportBatch')
        ->and($output)->toContain('RuntimeException: boom')
        ->and($output)->not->toContain($marker);
});

class VisibilityProbeFailingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $payloadMarker) {}

    public function handle(): void
    {
        throw new RuntimeException('visibility probe failed');
    }
}
