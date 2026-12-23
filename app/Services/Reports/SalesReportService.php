<?php

namespace App\Services\Reports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class SalesReportService
{
    public function query(array $filters): Builder
    {
        return $this->baseQuery($filters)
            ->leftJoin('sales_detail', 'sales_detail.sales_id', '=', 'sales.sales_id')
            ->select([
                'sales.sales_id',
                'sales.sales_number',
                'sales.sales_date',
                'sales.description',
                'sales.total_amount',
                'sys_user.username',
            ])
            ->selectRaw('COALESCE(SUM(sales_detail.quantity), 0) as total_items')
            ->groupBy(
                'sales.sales_id',
                'sales.sales_number',
                'sales.sales_date',
                'sales.description',
                'sales.total_amount',
                'sys_user.username'
            )
            ->orderByDesc('sales.sales_date')
            ->orderByDesc('sales.sales_id');
    }

    public function summary(array $filters): object
    {
        return $this->baseQuery($filters)
            ->selectRaw('COUNT(*) as transaction_count')
            ->selectRaw('COALESCE(SUM(sales.total_amount), 0) as total_sales')
            ->first();
    }

    public function salesMoneyIn(array $filters): string
    {
        return (string) $this->baseQuery($filters)
            ->join('transaction_details', 'transaction_details.transaction_id', '=', 'sales.transaction_id')
            ->sum('transaction_details.money_in');
    }

    private function baseQuery(array $filters): Builder
    {
        $search = $filters['search'] ?? null;

        return DB::table('sales')
            ->join('sys_user', 'sys_user.user_id', '=', 'sales.user_id')
            ->where('sales.status', 'posted')
            ->whereDate('sales.sales_date', '>=', $filters['start_date'])
            ->whereDate('sales.sales_date', '<=', $filters['end_date'])
            ->when($search, function (Builder $query, string $search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('sales.sales_number', 'like', "%$search%")
                        ->orWhere('sales.description', 'like', "%$search%")
                        ->orWhere('sys_user.username', 'like', "%$search%");
                });
            });
    }
}
