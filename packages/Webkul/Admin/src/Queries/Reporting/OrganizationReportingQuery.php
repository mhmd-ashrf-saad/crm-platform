<?php

namespace Webkul\Admin\Queries\Reporting;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Contact\Repositories\OrganizationRepository;

class OrganizationReportingQuery
{
    public function __construct(protected OrganizationRepository $organizationRepository) {}

    public function topOrganizationsByRevenue(Carbon $startDate, Carbon $endDate, ?int $limit = null): Collection
    {
        $tablePrefix = DB::getTablePrefix();

        return $this->organizationRepository
            ->resetModel()
            ->leftJoin('persons', 'organizations.id', '=', 'persons.organization_id')
            ->leftJoin('leads', 'persons.id', '=', 'leads.person_id')
            ->select('*', 'persons.id as id')
            ->addSelect(DB::raw('SUM('.$tablePrefix.'leads.lead_value) as revenue'))
            ->whereBetween('leads.closed_at', [$startDate, $endDate])
            ->having(DB::raw('SUM('.$tablePrefix.'leads.lead_value)'), '>', 0)
            ->groupBy('organization_id')
            ->orderBy('revenue', 'DESC')
            ->limit($limit)
            ->get();
    }
}
