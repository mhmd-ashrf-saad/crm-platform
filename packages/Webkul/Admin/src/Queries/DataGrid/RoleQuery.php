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

        if ($userIds = bouncer()->getAuthorizedUserIds()) {
            $ownRoleId = auth()->guard('user')->user()?->role_id;

            $queryBuilder->where(function ($query) use ($userIds, $ownRoleId) {
                $query->whereIn('roles.created_by', $userIds)
                    ->orWhere('roles.id', $ownRoleId);
            });
        }

        return $queryBuilder;
    }
}
