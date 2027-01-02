<?php

namespace App\Services\Reports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class FinanceReportService
{
    public function query(array $filters): Builder
    {
        return $this->baseQuery($filters)
            ->leftJoin('purchases', 'purchases.transaction_id', '=', 'transactions.transaction_id')
            ->leftJoin('suppliers', 'suppliers.supplier_id', '=', 'purchases.supplier_id')
            ->leftJoin('sales', 'sales.transaction_id', '=', 'transactions.transaction_id')
            ->select([
                'transactions.transaction_id',
                'transactions.transaction_number',
                'transactions.transaction_date',
                'transactions.description',
                'transactions.source_type',
                'transaction_type.transaction_type_code',
                'transaction_categories.transaction_categories_name',
                'purchases.purchase_number',
                'suppliers.supplier_name',
                'sales.sales_number',
            ])
            ->selectRaw('COALESCE(SUM(transaction_details.money_in), 0) as total_money_in')
            ->selectRaw('COALESCE(SUM(transaction_details.money_out), 0) as total_money_out')
            ->groupBy(
                'transactions.transaction_id',
                'transactions.transaction_number',
                'transactions.transaction_date',
                'transactions.description',
                'transactions.source_type',
                'transaction_type.transaction_type_code',
                'transaction_categories.transaction_categories_name',
                'purchases.purchase_number',
                'suppliers.supplier_name',
                'sales.sales_number'
            )
            ->orderByDesc('transactions.transaction_date')
            ->orderByDesc('transactions.transaction_id');
    }

    public function summary(array $filters): object
    {
        return $this->baseQuery($filters)
            ->selectRaw('COALESCE(SUM(transaction_details.money_in), 0) as total_money_in')
            ->selectRaw('COALESCE(SUM(transaction_details.money_out), 0) as total_money_out')
            ->first();
    }

    private function baseQuery(array $filters): Builder
    {
        $search = $filters['search'] ?? null;

        return DB::table('transactions')
            ->join('transaction_details', 'transaction_details.transaction_id', '=', 'transactions.transaction_id')
            ->leftJoin('account', 'account.account_id', '=', 'transaction_details.account_id')
            ->join('transaction_type', 'transaction_type.transaction_type_id', '=', 'transactions.transaction_type_id')
            ->join('transaction_categories', 'transaction_categories.transaction_categories_id', '=', 'transactions.transaction_categories_id')
            ->whereDate('transactions.transaction_date', '>=', $filters['start_date'])
            ->whereDate('transactions.transaction_date', '<=', $filters['end_date'])
            ->when($filters['account_id'] ?? null, fn (Builder $query, int $accountId) => $query->where('transaction_details.account_id', $accountId))
            ->when($filters['transaction_type_id'] ?? null, fn (Builder $query, int $typeId) => $query->where('transactions.transaction_type_id', $typeId))
            ->when($filters['transaction_categories_id'] ?? null, fn (Builder $query, int $categoryId) => $query->where('transactions.transaction_categories_id', $categoryId))
            ->when($search, function (Builder $query, string $search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('transactions.transaction_number', 'like', "%$search%")
                        ->orWhere('transactions.description', 'like', "%$search%")
                        ->orWhere('transaction_categories.transaction_categories_name', 'like', "%$search%")
                        ->orWhere('account.account_name', 'like', "%$search%");
                });
            });
    }
}
