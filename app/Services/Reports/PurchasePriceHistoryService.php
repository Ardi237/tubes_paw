<?php

namespace App\Services\Reports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PurchasePriceHistoryService
{
    public function query(array $filters): Builder
    {
        return DB::table('purchase_details')
            ->join('purchases', 'purchases.purchase_id', '=', 'purchase_details.purchase_id')
            ->join('suppliers', 'suppliers.supplier_id', '=', 'purchases.supplier_id')
            ->join('goods', 'goods.goods_id', '=', 'purchase_details.goods_id')
            ->join('product', 'product.product_id', '=', 'goods.product_id')
            ->where('purchases.status', 'posted')
            ->when($filters['product_id'], fn (Builder $query, int $id) => $query->where('product.product_id', $id))
            ->when($filters['supplier_id'], fn (Builder $query, int $id) => $query->where('suppliers.supplier_id', $id))
            ->when($filters['start_date'], fn (Builder $query, string $date) => $query->whereDate('purchases.purchase_date', '>=', $date))
            ->when($filters['end_date'], fn (Builder $query, string $date) => $query->whereDate('purchases.purchase_date', '<=', $date))
            ->select([
                'purchase_details.purchase_detail_id',
                'purchase_details.quantity',
                'purchase_details.purchase_price',
                'purchase_details.conversion_quantity',
                'purchase_details.subtotal',
                'purchases.purchase_id',
                'purchases.purchase_number',
                'purchases.purchase_date',
                'suppliers.supplier_id',
                'suppliers.supplier_name',
                'product.product_id',
                'product.product_code',
                'product.product_name',
            ])
            ->orderByDesc('purchases.purchase_date')
            ->orderByDesc('purchase_details.purchase_detail_id');
    }
}
