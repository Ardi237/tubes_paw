<?php

namespace App\Services\Reports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PurchaseReportService
{
    private const SORTS = [
        'date_desc' => ['purchases.purchase_date', 'desc'],
        'date_asc' => ['purchases.purchase_date', 'asc'],
        'total_desc' => ['purchases.total_amount', 'desc'],
        'total_asc' => ['purchases.total_amount', 'asc'],
    ];

    public function normalizeSort(mixed $sort): string
    {
        return is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'date_desc';
    }

    public function query(array $filters): Builder
    {
        [$sortColumn, $sortDirection] = self::SORTS[$this->normalizeSort($filters['sort'] ?? null)];

        return $this->baseQuery($filters)
            ->select([
                'purchases.purchase_id',
                'purchases.purchase_number',
                'purchases.purchase_date',
                'purchases.total_amount',
                'suppliers.supplier_name',
            ])
            ->selectSub(
                DB::table('purchase_details')
                    ->whereColumn('purchase_details.purchase_id', 'purchases.purchase_id')
                    ->selectRaw('COUNT(DISTINCT purchase_details.goods_id)'),
                'goods_count'
            )
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('purchases.purchase_id', $sortDirection);
    }

    public function summary(array $filters): object
    {
        return $this->baseQuery($filters)
            ->selectRaw('COUNT(*) as purchase_count')
            ->selectRaw('COALESCE(SUM(purchases.total_amount), 0) as total_purchases')
            ->first();
    }

    private function baseQuery(array $filters): Builder
    {
        return DB::table('purchases')
            ->join('suppliers', 'suppliers.supplier_id', '=', 'purchases.supplier_id')
            ->where('purchases.status', 'posted')
            ->whereDate('purchases.purchase_date', '>=', $filters['start_date'])
            ->whereDate('purchases.purchase_date', '<=', $filters['end_date'])
            ->when($filters['supplier_id'], fn (Builder $query, int $id) => $query->where('purchases.supplier_id', $id))
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where('purchases.purchase_number', 'like', "%$search%"));
    }
}
