<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class WebhookQuery
{
    public function build(): Builder
    {
        return DB::table('webhooks')
            ->addSelect(
                'webhooks.id',
                'webhooks.name',
                'webhooks.entity_type',
                'webhooks.end_point'
            );
    }
}
