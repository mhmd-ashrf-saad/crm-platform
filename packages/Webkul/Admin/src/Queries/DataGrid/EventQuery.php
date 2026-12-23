<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class EventQuery
{
    public function build(): Builder
    {
        return DB::table('marketing_events')
            ->addSelect(
                'marketing_events.id',
                'marketing_events.name',
                'marketing_events.description',
                'marketing_events.date',
            );
    }
}
