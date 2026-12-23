<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ImportQuery
{
    public function build(): Builder
    {
        return DB::table('imports')
            ->select(
                'id',
                'state',
                'file_path',
                'error_file_path',
                'started_at',
                'completed_at',
                'type',
                'summary',
            );
    }
}
