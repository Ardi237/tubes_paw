<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\View\View;

class FinanceOverviewController extends Controller
{
    public function index(): View
    {
        $accounts = Account::query()
            ->with(['accountType', 'balance'])
            ->orderByDesc('is_active')
            ->orderBy('account_name')
            ->get();

        $totalBalance = AccountBalance::query()
            ->whereHas('account', fn ($query) => $query->where('is_active', true))
            ->sum('current_balance');
        $totalMoneyIn = TransactionDetail::query()->sum('money_in');
        $totalMoneyOut = TransactionDetail::query()->sum('money_out');

        $transactions = Transaction::query()
            ->with([
                'transactionType',
                'transactionCategory',
                'details.account',
                'purchase.supplier',
            ])
            ->latest('transaction_date')
            ->paginate(15);

        return view('finance.index', compact(
            'accounts',
            'totalBalance',
            'totalMoneyIn',
            'totalMoneyOut',
            'transactions'
        ));
    }
}
