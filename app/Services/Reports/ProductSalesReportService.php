<?php

namespace App\Services\Reports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ProductSalesReportService
{
    private const SORTS = [
        'revenue_desc' => ['revenue', 'desc'],
        'revenue_asc' => ['revenue', 'asc'],
        'frequency_desc' => ['sales_frequency', 'desc'],
        'units_desc' => ['units_sold', 'desc'],
        'name_asc' => ['product.product_name', 'asc'],
    ];

    public function normalizeSort(mixed $sort): string
    {
        return is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'revenue_desc';
    }

    public function query(array $filters): Builder
    {
        [$sortColumn, $sortDirection] = self::SORTS[$this->normalizeSort($filters['sort'] ?? null)];

        $goods = $this->detailQuery($filters)
            ->join('sales_goods', 'sales_goods.sales_detail_id', '=', 'sales_detail.sales_detail_id')
            ->join('goods', 'goods.goods_id', '=', 'sales_goods.goods_id')
            ->select([
                'goods.product_id',
                'sales.sales_id',
                'sales_detail.quantity',
                'sales_detail.subtotal',
            ]);

        $services = $this->detailQuery($filters)
            ->join('sales_services', 'sales_services.sales_detail_id', '=', 'sales_detail.sales_detail_id')
            ->join('service_variants', 'service_variants.service_variant_id', '=', 'sales_services.service_variant_id')
            ->join('services', 'services.services_id', '=', 'service_variants.services_id')
            ->select([
                'services.product_id',
                'sales.sales_id',
                'sales_detail.quantity',
                'sales_detail.subtotal',
            ]);

        return DB::query()
            ->fromSub($goods->unionAll($services), 'item_sales')
            ->join('product', 'product.product_id', '=', 'item_sales.product_id')
            ->when($filters['product_type'], fn (Builder $query, string $type) => $query->where('product.product_type', $type))
            ->select([
                'product.product_id',
                'product.product_code',
                'product.product_name',
                'product.product_type',
            ])
            ->selectRaw('SUM(item_sales.quantity) as units_sold')
            ->selectRaw('COUNT(DISTINCT item_sales.sales_id) as sales_frequency')
            ->selectRaw('SUM(item_sales.subtotal) as revenue')
            ->groupBy('product.product_id', 'product.product_code', 'product.product_name', 'product.product_type')
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('product.product_name')
            ->orderBy('product.product_id');
    }

    private function detailQuery(array $filters): Builder
    {
        return DB::table('sales')
            ->join('sales_detail', 'sales_detail.sales_id', '=', 'sales.sales_id')
            ->where('sales.status', 'posted')
            ->whereDate('sales.sales_date', '>=', $filters['start_date'])
            ->whereDate('sales.sales_date', '<=', $filters['end_date']);
    }
}
