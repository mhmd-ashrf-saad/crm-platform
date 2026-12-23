<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class WarehouseQuery
{
    public function build(): Builder
    {
        return DB::table('warehouses')
            ->leftJoin('product_inventories', 'warehouses.id', '=', 'product_inventories.warehouse_id')
            ->select(
                'warehouses.id',
                'warehouses.name',
                'warehouses.contact_name',
                'warehouses.contact_emails',
                'warehouses.contact_numbers',
                'warehouses.created_at',
            )
            ->addSelect(DB::raw('count(DISTINCT '.DB::getTablePrefix().'product_inventories.product_id) as products'))
            ->groupBy('warehouses.id');
    }
}
