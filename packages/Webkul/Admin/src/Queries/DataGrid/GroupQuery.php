<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class GroupQuery
{
    public function build(): Builder
    {
        return DB::table('groups')
            ->addSelect(
                'groups.id',
                'groups.name',
                'groups.description'
            );
    }
}
