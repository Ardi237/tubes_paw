<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\AccountBalance;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\Reports\FinanceReportService;
use App\Services\Reports\SalesReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected SalesReportService $salesReportService,
        protected FinanceReportService $financeReportService
    ) {}

    public function owner(ReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $salesSummary = $this->salesReportService->summary($filters);
        $financeSummary = $this->financeReportService->summary($filters);
        $totalProducts = Product::query()->where('is_active', true)->count();
        $totalSuppliers = Supplier::query()->where('is_active', true)->count();
        $totalBalance = AccountBalance::query()
            ->whereHas('account', fn ($query) => $query->where('is_active', true))
            ->sum('current_balance');
        $recentTransactions = $this->financeReportService
            ->query($filters)
            ->limit(5)
            ->get();

        return view('dashboard.owner', compact(
            'filters',
            'salesSummary',
            'financeSummary',
            'totalProducts',
            'totalSuppliers',
            'totalBalance',
            'recentTransactions'
        ));
    }
}
