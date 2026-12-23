<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class OrganizationQuery
{
    public function build(): Builder
    {
        $queryBuilder = DB::table('organizations')
            ->addSelect(
                'organizations.id',
                'organizations.name',
                'organizations.address',
                'organizations.created_at'
            )
            ->selectSub(
                DB::table('persons')
                    ->selectRaw('count(*)')
                    ->whereColumn('persons.organization_id', 'organizations.id'),
                'persons_count'
            );

        if (($userIds = bouncer()->getAuthorizedUserIds()) !== null) {
            $queryBuilder->whereIn('organizations.user_id', $userIds);
        }

        return $queryBuilder;
    }
}
