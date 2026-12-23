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

        if (($userIds = bouncer()->getAuthorizedUserIds()) !== null) {
            $queryBuilder->whereIn('tags.user_id', $userIds);
        }

        return $queryBuilder;
    }
}
