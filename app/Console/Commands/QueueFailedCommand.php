<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class QueueFailedCommand extends Command
{
    protected $signature = 'sijilna:queue-failed {--limit=20 : Newest failed jobs to list}';

    protected $description = 'Report failed queue jobs without payloads; exits non-zero while any exist';

    public function handle(): int
    {
        $connection = config('queue.failed.database') ?: config('database.default');
        $table = (string) config('queue.failed.table', 'failed_jobs');

        try {
            $query = DB::connection($connection)->table($table);
            $total = (clone $query)->count();
            $rows = $query
                ->orderByDesc('failed_at')
                ->orderByDesc('id')
                ->limit(max(1, (int) $this->option('limit')))
                ->get();
        } catch (Throwable $e) {
            $this->error("Could not read failed queue jobs from [{$table}]: {$e->getMessage()}");

            return self::FAILURE;
        }

        if ($total === 0) {
            $this->info('No failed queue jobs.');

            return self::SUCCESS;
        }

        $this->error("{$total} failed queue job(s) in [{$table}].");

        $this->table(
            ['ID', 'UUID', 'Connection', 'Queue', 'Job', 'Failed at', 'Exception'],
            $rows->map(fn ($row) => [
                $row->id,
                $row->uuid ?? '',
                $row->connection,
                $row->queue,
                $this->jobName((string) $row->payload),
                (string) $row->failed_at,
                $this->firstLine((string) $row->exception),
            ])->all()
        );

        return self::FAILURE;
    }

    private function jobName(string $payload): string
    {
        $decoded = json_decode($payload, true);

        if (! is_array($decoded)) {
            return '(unreadable payload)';
        }

        if (is_string($decoded['displayName'] ?? null) && $decoded['displayName'] !== '') {
            return $decoded['displayName'];
        }

        if (is_string($decoded['job'] ?? null) && $decoded['job'] !== '') {
            return $decoded['job'];
        }

        return '(unknown job)';
    }

    private function firstLine(string $exception): string
    {
        $line = trim(strtok($exception, "\n") ?: '');

        return mb_strlen($line) > 200 ? mb_substr($line, 0, 200).'...' : $line;
    }
}
