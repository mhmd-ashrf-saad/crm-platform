<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class QuoteQuery
{
    public function build(): Builder
    {
        $queryBuilder = DB::table('quotes')
            ->addSelect(
                'quotes.id',
                'quotes.subject',
                'quotes.expired_at',
                'quotes.sub_total',
                'quotes.discount_amount',
                'quotes.tax_amount',
                'quotes.adjustment_amount',
                'quotes.grand_total',
                'quotes.created_at',
                'users.id as user_id',
                'users.name as sales_person',
                'persons.id as person_id',
                'persons.name as person_name',
                'quotes.expired_at as expired_quotes'
            )
            ->leftJoin('users', 'quotes.user_id', '=', 'users.id')
            ->leftJoin('persons', 'quotes.person_id', '=', 'persons.id');

        if (($userIds = bouncer()->getAuthorizedUserIds()) !== null) {
            $queryBuilder->whereIn('quotes.user_id', $userIds);
        }

        return $queryBuilder;
    }

    public function expiredQuotesFilter(bool $expiredOnly): Expression
    {
        $tablePrefix = DB::getTablePrefix();

        $operator = $expiredOnly ? '>=' : '<';

        return DB::raw('DATEDIFF(NOW(), '.$tablePrefix.'quotes.expired_at) '.$operator.' '.$tablePrefix.'NOW()');
    }
}
