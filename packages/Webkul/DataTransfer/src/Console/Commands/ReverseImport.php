<?php

namespace Webkul\DataTransfer\Console\Commands;

use Illuminate\Console\Command;
use Webkul\DataTransfer\Helpers\ImportReverser;
use Webkul\DataTransfer\Models\Import;

class ReverseImport extends Command
{
    protected $signature = 'data-transfer:reverse-import {import : The import id to reverse} {--dry-run : Report what would be reversed or refused, without writing}';

    protected $description = 'Reverse one import from its ledger: delete the records it created that nothing has touched since, and report per row what was refused and why';

    public function handle(ImportReverser $reverser): int
    {
        $importId = (int) $this->argument('import');

        if (! Import::query()->whereKey($importId)->exists()) {
            $this->error("Import {$importId} not found.");

            return self::FAILURE;
        }

        $report = $reverser->reverse($importId, (bool) $this->option('dry-run'));

        if ($report['rows'] === []) {
            $this->warn("Import {$importId} has no ledger rows; nothing to reverse.");

            return self::SUCCESS;
        }

        $this->table(
            ['Entity', 'ID', 'Action', 'Source', 'Outcome', 'Reason'],
            array_map(fn ($row) => [
                $row['entity_type'],
                $row['entity_id'],
                $row['action'],
                $row['source_identifier'],
                $row['status'],
                $row['reason'],
            ], $report['rows'])
        );

        $counts = array_count_values(array_column($report['rows'], 'status'));

        if ($report['dry_run']) {
            $this->info('Dry run: nothing was changed.');
        }

        foreach ($counts as $status => $count) {
            $this->line("{$status}: {$count}");
        }

        return self::SUCCESS;
    }
}
