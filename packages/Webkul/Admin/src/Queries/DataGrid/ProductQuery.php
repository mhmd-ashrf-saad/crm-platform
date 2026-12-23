<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ProductQuery
{
    public function build(mixed $warehouseId = null): Builder
    {
        $tablePrefix = DB::getTablePrefix();

        $queryBuilder = DB::table('products')
            ->leftJoin('product_inventories', 'products.id', '=', 'product_inventories.product_id')
            ->leftJoin('product_tags', 'products.id', '=', 'product_tags.product_id')
            ->leftJoin('tags', 'tags.id', '=', 'product_tags.tag_id')
            ->select(
                'products.id',
                'products.sku',
                'products.name',
                'products.price',
                'tags.name as tag_name',
            )
            ->addSelect(DB::raw('SUM('.$tablePrefix.'product_inventories.in_stock) as total_in_stock'))
            ->addSelect(DB::raw('SUM('.$tablePrefix.'product_inventories.allocated) as total_allocated'))
            ->addSelect(DB::raw('SUM('.$tablePrefix.'product_inventories.in_stock - '.$tablePrefix.'product_inventories.allocated) as total_on_hand'))
            ->groupBy('products.id');

        if ($warehouseId) {
            $queryBuilder->where('product_inventories.warehouse_id', $warehouseId);
        }

        return $queryBuilder;
    }

    public function totalInStockExpression(): Expression
    {
        return DB::raw('SUM('.DB::getTablePrefix().'product_inventories.in_stock)');
    }

    public function totalAllocatedExpression(): Expression
    {
        return DB::raw('SUM('.DB::getTablePrefix().'product_inventories.allocated)');
    }

    public function totalOnHandExpression(): Expression
    {
        return DB::raw('SUM('.DB::getTablePrefix().'product_inventories.in_stock - '.DB::getTablePrefix().'product_inventories.allocated)');
    }
}
