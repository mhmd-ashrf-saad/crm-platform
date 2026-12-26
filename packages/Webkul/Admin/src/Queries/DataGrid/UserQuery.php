<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class UserQuery
{
    public function build(): Builder
    {
        $tablePrefix = DB::getTablePrefix();

        $queryBuilder = DB::table('users')
            ->addSelect(
                'users.id',
                'users.name',
                'users.email',
                'users.image',
                'users.status',
                'users.created_at',
                DB::raw('GROUP_CONCAT(DISTINCT '.$tablePrefix.'groups.name ORDER BY '.$tablePrefix.'groups.name SEPARATOR \', \') as group_name')
            )
            ->leftJoin('user_groups', 'users.id', '=', 'user_groups.user_id')
            ->leftJoin('groups', 'user_groups.group_id', '=', 'groups.id')
            ->groupBy('users.id');

        // Scope to the acting user's data scope; `null` is global, an empty scope hides every user.
        bouncer()->constrain($queryBuilder, function ($query, array $userIds) {
            $query->where(function ($query) use ($userIds) {
                $query->whereIn('users.created_by', $userIds)
                    ->orWhereIn('users.id', $userIds);
            });
        });

        return $queryBuilder;
    }
}
