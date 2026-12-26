<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class RoleQuery
{
    public function build(): Builder
    {
        $queryBuilder = DB::table('roles')
            ->addSelect(
                'roles.id',
                'roles.name',
                'roles.description',
                'roles.permission_type'
            );

        // Data scope: `null` is global; an empty scope still hides every role except the user's own.
        bouncer()->constrain($queryBuilder, function ($query, array $userIds) {
            // The user's own role stays visible so they can see the role they belong to.
            $ownRoleId = auth()->guard('user')->user()?->role_id;

            $query->where(function ($query) use ($userIds, $ownRoleId) {
                $query->whereIn('roles.created_by', $userIds)
                    ->orWhere('roles.id', $ownRoleId);
            });
        });

        return $queryBuilder;
    }
}
