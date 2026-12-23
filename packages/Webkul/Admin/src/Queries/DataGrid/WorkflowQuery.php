<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class WorkflowQuery
{
    public function build(): Builder
    {
        return DB::table('workflows')
            ->addSelect(
                'workflows.id',
                'workflows.name',
            );
    }
}
