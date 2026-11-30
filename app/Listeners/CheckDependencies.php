<?php

namespace App\Listeners;

use App\Exceptions\UnhealthyDependency;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class CheckDependencies
{
    public function handle(DiagnosingHealth $event): void
    {
        $this->assertDatabaseAnswers();

        $this->assertQueueAnswers();
    }

    protected function assertDatabaseAnswers(): void
    {
        try {
            // Connecting proves the socket; running a statement proves the database answers.
            DB::connection()->select('select 1');
        } catch (Throwable $e) {
            throw new UnhealthyDependency('The database did not answer a query.', 0, $e);
        }
    }

    protected function assertQueueAnswers(): void
    {
        $name = (string) config('queue.default');

        $config = (array) config("queue.connections.{$name}", []);

        $driver = $config['driver'] ?? $name;

        if (in_array($driver, ['sync', 'null'], true)) {
            // No backend to reach; a dead worker is invisible to a stateless probe either
            // way, which is what crm-86i's supervision and the heartbeat are for.
            return;
        }

        if ($driver === 'database') {
            $table = $config['table'] ?? 'jobs';

            try {
                DB::connection($config['connection'] ?? null)->table($table)->limit(1)->count();
            } catch (Throwable $e) {
                throw new UnhealthyDependency('The queue could not store or read a job.', 0, $e);
            }

            return;
        }

        if ($driver === 'redis') {
            try {
                Redis::connection($config['connection'] ?? 'default')->ping();
            } catch (Throwable $e) {
                throw new UnhealthyDependency('The queue backend did not answer.', 0, $e);
            }

            return;
        }

        // sqs and beanstalkd are not probed: this fork ships `sync`, and reporting a
        // backend unhealthy without having looked at it only teaches the operator to ignore the page.
    }
}
