<?php

namespace Webkul\Admin\Queries\Reporting;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Lead\Repositories\ProductRepository;

class ProductReportingQuery
{
    public function __construct(protected ProductRepository $productRepository) {}

    public function topSellingProductsByRevenue(Carbon $startDate, Carbon $endDate, ?int $limit = null): Collection
    {
        $tablePrefix = DB::getTablePrefix();

        return $this->productRepository
            ->resetModel()
            ->with('product')
            ->leftJoin('leads', 'lead_products.lead_id', '=', 'leads.id')
            ->leftJoin('products', 'lead_products.product_id', '=', 'products.id')
            ->select('*')
            ->addSelect(DB::raw('SUM('.$tablePrefix.'lead_products.amount) as revenue'))
            ->whereBetween('leads.closed_at', [$startDate, $endDate])
            ->when(
                ($userIds = bouncer()->getAuthorizedUserIds()) !== null,
                fn ($query) => $query->whereIn('leads.user_id', $userIds)
            )
            ->having(DB::raw('SUM('.$tablePrefix.'lead_products.amount)'), '>', 0)
            ->groupBy('product_id')
            ->orderBy('revenue', 'DESC')
            ->limit($limit)
            ->get();
    }

    public function topSellingProductsByQuantity(Carbon $startDate, Carbon $endDate, ?int $limit = null): Collection
    {
        $tablePrefix = DB::getTablePrefix();

        return $this->productRepository
            ->resetModel()
            ->with('product')
            ->leftJoin('leads', 'lead_products.lead_id', '=', 'leads.id')
            ->leftJoin('products', 'lead_products.product_id', '=', 'products.id')
            ->select('*')
            ->addSelect(DB::raw('SUM('.$tablePrefix.'lead_products.quantity) as total_qty_ordered'))
            ->whereBetween('leads.closed_at', [$startDate, $endDate])
            ->having(DB::raw('SUM('.$tablePrefix.'lead_products.quantity)'), '>', 0)
            ->groupBy('product_id')
            ->orderBy('total_qty_ordered', 'DESC')
            ->limit($limit)
            ->get();
    }
}
