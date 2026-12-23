<?php

namespace App\Services\Reports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StockReportService
{
    public function query(array $filters): Builder
    {
        $search = $filters['search'] ?? null;

        return DB::table('product_movements')
            ->join('goods', 'goods.goods_id', '=', 'product_movements.goods_id')
            ->join('product', 'product.product_id', '=', 'goods.product_id')
            ->leftJoin('purchase_movements', 'purchase_movements.product_movement_id', '=', 'product_movements.product_movement_id')
            ->leftJoin('purchase_details', 'purchase_details.purchase_detail_id', '=', 'purchase_movements.purchase_detail_id')
            ->leftJoin('purchases', 'purchases.purchase_id', '=', 'purchase_details.purchase_id')
            ->leftJoin('sale_movements', 'sale_movements.product_movement_id', '=', 'product_movements.product_movement_id')
            ->leftJoin('sales_detail', 'sales_detail.sales_detail_id', '=', 'sale_movements.sales_detail_id')
            ->leftJoin('sales', 'sales.sales_id', '=', 'sales_detail.sales_id')
            ->whereDate('product_movements.created_at', '>=', $filters['start_date'])
            ->whereDate('product_movements.created_at', '<=', $filters['end_date'])
            ->when($filters['source_type'] ?? null, fn (Builder $query, string $source) => $query->where('product_movements.source_type', $source))
            ->when($search, function (Builder $query, string $search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('product.product_code', 'like', "%$search%")
                        ->orWhere('product.product_name', 'like', "%$search%")
                        ->orWhere('purchases.purchase_number', 'like', "%$search%")
                        ->orWhere('sales.sales_number', 'like', "%$search%");
                });
            })
            ->select([
                'product_movements.*',
                'product.product_code',
                'product.product_name',
                'purchases.purchase_number',
                'sales.sales_number',
            ])
            ->orderByDesc('product_movements.created_at')
            ->orderByDesc('product_movements.product_movement_id');
    }
}
