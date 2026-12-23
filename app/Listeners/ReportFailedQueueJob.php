<?php

namespace App\Listeners;

use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Log;

class ReportFailedQueueJob
{
    public function handle(JobFailed $event): void
    {
        $job = $event->job;
        $message = trim(preg_replace('/\s+/', ' ', $event->exception->getMessage()) ?? '');

        // Log only: a transient provider failure is an ops condition, not a Sentry defect event.
        Log::error('Queued job failed.', [
            'job' => method_exists($job, 'resolveName') ? $job->resolveName() : $job->getName(),
            'connection' => $event->connectionName,
            'queue' => $job->getQueue(),
            'exception' => $event->exception::class,
            'message' => mb_substr($message, 0, 300),
        ]);
    }
}
