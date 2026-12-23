<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReverseTransactionRequest;
use App\Http\Requests\StoreManualTransactionRequest;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\TransactionType;
use App\Services\FinanceReconciliationService;
use App\Services\FinanceReversalService;
use App\Services\ManualFinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FinanceTransactionController extends Controller
{
    public function create(): View
    {
        $types = TransactionType::query()
            ->where('is_active', true)
            ->whereIn('transaction_type_code', ['IN', 'OUT'])
            ->orderBy('transaction_type_name')
            ->get();
        $categories = TransactionCategory::query()
            ->where('is_active', true)
            ->where('is_system', false)
            ->orderBy('transaction_categories_name')
            ->get();
        $accounts = Account::query()
            ->with('balance')
            ->where('is_active', true)
            ->whereHas('balance')
            ->orderBy('account_name')
            ->get();

        return view('finance.transactions.create', compact('types', 'categories', 'accounts'));
    }

    public function store(
        StoreManualTransactionRequest $request,
        ManualFinanceService $manualFinanceService
    ): RedirectResponse {
        $transaction = $manualFinanceService->post(
            $request->validated(),
            (int) Auth::id()
        );

        return redirect()
            ->route('finance.transactions.show', $transaction)
            ->with('success', 'Transaksi manual berhasil diposting.');
    }

    public function show(Transaction $transaction): View
    {
        $transaction->load([
            'transactionType',
            'transactionCategory',
            'createdBy',
            'details.account',
            'reversal.reversalTransaction',
            'reversal.performedBy',
            'reverses.originalTransaction',
            'sale',
            'purchase',
        ]);

        return view('finance.transactions.show', compact('transaction'));
    }

    public function reverse(
        ReverseTransactionRequest $request,
        Transaction $transaction,
        FinanceReversalService $financeReversalService
    ): RedirectResponse {
        $reversal = $financeReversalService->reverse(
            $transaction,
            (int) Auth::id(),
            $request->validated('reason')
        );

        return redirect()
            ->route('finance.transactions.show', $reversal->reversal_transaction_id)
            ->with('success', 'Reversal berhasil dibuat tanpa mengubah transaksi asli.');
    }

    public function reconciliation(FinanceReconciliationService $service): View
    {
        $results = $service->reconcile();

        return view('finance.reconciliation', compact('results'));
    }
}
