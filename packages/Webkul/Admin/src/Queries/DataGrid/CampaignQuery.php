<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class CampaignQuery
{
    public function build(): Builder
    {
        return DB::table('marketing_campaigns')
            ->addSelect(
                'marketing_campaigns.id',
                'marketing_campaigns.name',
                'marketing_campaigns.subject',
                'marketing_campaigns.status',
            );
    }
}
