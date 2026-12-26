<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TagQuery
{
    public function build(): Builder
    {
        $queryBuilder = DB::table('tags')
            ->addSelect(
                'tags.id',
                'tags.name',
                'tags.color',
                'tags.created_at',
                'users.name as user_name',
            )
            ->leftJoin('users', 'tags.user_id', '=', 'users.id');

        bouncer()->constrain($queryBuilder, 'tags.user_id');

        return $queryBuilder;
    }
}
