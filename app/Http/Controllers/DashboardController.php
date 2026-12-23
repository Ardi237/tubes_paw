<?php

namespace App\Http\Controllers;

use App\Models\AccountBalance;
use App\Models\Product;
use App\Models\SaleDetail;
use App\Models\Supplier;
use App\Models\Transaction;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function owner(): View
    {
        $totalSales = SaleDetail::query()->sum('subtotal');
        $totalProducts = Product::query()->where('is_active', true)->count();
        $totalSuppliers = Supplier::query()->where('is_active', true)->count();
        $totalBalance = AccountBalance::query()
            ->whereHas('account', fn ($query) => $query->where('is_active', true))
            ->sum('current_balance');
        $recentTransactions = Transaction::query()
            ->with(['transactionCategory', 'purchase'])
            ->latest('transaction_date')
            ->limit(5)
            ->get();

        return view('dashboard.owner', compact(
            'totalSales',
            'totalProducts',
            'totalSuppliers',
            'totalBalance',
            'recentTransactions'
        ));
    }
}
