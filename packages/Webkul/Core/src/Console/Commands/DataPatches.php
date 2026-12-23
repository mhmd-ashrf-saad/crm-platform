<?php

namespace Webkul\Core\Console\Commands;

use Illuminate\Console\Command;
use Webkul\Core\DataPatch\DataPatchRunner;

class DataPatches extends Command
{
    protected $signature = 'sijilna:data-patches
        { --force : Re-apply every registered patch even when already recorded. }';

    protected $description = 'Run the registered idempotent data patches after migrations.';

    public function handle(DataPatchRunner $runner): int
    {
        $results = $runner->runAll((bool) $this->option('force'));

        if ($results === []) {
            $this->info('No data patches registered.');

            return self::SUCCESS;
        }

        foreach ($results as $key => $status) {
            $this->line(sprintf('%-8s %s', $status, $key));
        }

        $applied = count(array_filter($results, fn (string $status) => $status === 'applied'));
        $skipped = count($results) - $applied;

        $this->info(sprintf('Data patches: %d applied, %d skipped.', $applied, $skipped));

        return self::SUCCESS;
    }
}
