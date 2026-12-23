<?php

namespace Webkul\Admin\Queries\Reporting;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Contact\Repositories\PersonRepository;

class PersonReportingQuery
{
    public function __construct(protected PersonRepository $personRepository) {}

    public function topCustomersByRevenue(Carbon $startDate, Carbon $endDate, ?int $limit = null): Collection
    {
        $tablePrefix = DB::getTablePrefix();

        return $this->personRepository
            ->resetModel()
            ->leftJoin('leads', 'persons.id', '=', 'leads.person_id')
            ->select('*', 'persons.id as id')
            ->addSelect(DB::raw('SUM('.$tablePrefix.'leads.lead_value) as revenue'))
            ->whereBetween('leads.closed_at', [$startDate, $endDate])
            ->when(
                ($userIds = bouncer()->getAuthorizedUserIds()) !== null,
                fn ($query) => $query->whereIn('leads.user_id', $userIds)
            )
            ->having(DB::raw('SUM('.$tablePrefix.'leads.lead_value)'), '>', 0)
            ->groupBy('person_id')
            ->orderBy('revenue', 'DESC')
            ->limit($limit)
            ->get();
    }
}
