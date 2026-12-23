<?php

namespace Webkul\DataTransfer\Queries;

use Illuminate\Support\Facades\DB;
use Webkul\DataTransfer\Repositories\ImportBatchRepository;

class ImportBatchSummaryQuery
{
    public function __construct(protected ImportBatchRepository $importBatchRepository) {}

    public function summaryForImport(int $importId): array
    {
        return $this->summaryQuery()
            ->where('import_id', $importId)
            ->groupBy('import_id')
            ->first()
            ->toArray();
    }

    public function summaryForImportState(int $importId, string $state): ?array
    {
        return $this->summaryQuery()
            ->where('import_id', $importId)
            ->where('state', $state)
            ->groupBy('import_id')
            ->first()
            ?->toArray();
    }

    protected function summaryQuery()
    {
        return $this->importBatchRepository
            ->select(
                DB::raw('SUM(json_unquote(json_extract(summary, \'$."created"\'))) AS created'),
                DB::raw('SUM(json_unquote(json_extract(summary, \'$."updated"\'))) AS updated'),
                DB::raw('SUM(json_unquote(json_extract(summary, \'$."deleted"\'))) AS deleted'),
            );
    }
}
