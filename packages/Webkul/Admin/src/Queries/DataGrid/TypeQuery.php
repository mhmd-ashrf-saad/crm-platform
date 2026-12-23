<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TypeQuery
{
    public function build(): Builder
    {
        return DB::table('lead_types')
            ->addSelect(
                'lead_types.id',
                'lead_types.name'
            );
    }
}
