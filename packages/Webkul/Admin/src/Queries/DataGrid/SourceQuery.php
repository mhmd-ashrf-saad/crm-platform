<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class SourceQuery
{
    public function build(): Builder
    {
        return DB::table('lead_sources')
            ->addSelect(
                'lead_sources.id',
                'lead_sources.name',
            );
    }
}
