<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFinanceCategoryRequest;
use App\Http\Requests\UpdateFinanceCategoryRequest;
use App\Models\TransactionCategory;
use App\Models\TransactionType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FinanceCategoryController extends Controller
{
    public function index(): View
    {
        $categories = TransactionCategory::query()
            ->with(['transactionType'])
            ->withCount('transactions')
            ->orderByDesc('is_system')
            ->orderBy('transaction_categories_name')
            ->get();
        $types = TransactionType::query()
            ->where('is_active', true)
            ->whereIn('transaction_type_code', ['IN', 'OUT'])
            ->orderBy('transaction_type_name')
            ->get();

        return view('finance.categories.index', compact('categories', 'types'));
    }

    public function store(StoreFinanceCategoryRequest $request): RedirectResponse
    {
        TransactionCategory::query()->create([
            ...$request->validated(),
            'is_active' => true,
            'is_system' => false,
        ]);

        return back()->with('success', 'Kategori transaksi berhasil dibuat.');
    }

    public function update(
        UpdateFinanceCategoryRequest $request,
        TransactionCategory $transactionCategory
    ): RedirectResponse {
        if ($transactionCategory->is_system || $transactionCategory->transactions()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Kategori sistem atau kategori yang sudah dipakai tidak dapat diubah.',
            ]);
        }

        $transactionCategory->update($request->validated());

        return back()->with('success', 'Kategori transaksi berhasil diperbarui.');
    }

    public function deactivate(TransactionCategory $transactionCategory): RedirectResponse
    {
        if ($transactionCategory->is_system) {
            throw ValidationException::withMessages([
                'category' => 'Kategori sistem tidak dapat dinonaktifkan.',
            ]);
        }

        $transactionCategory->update(['is_active' => false]);

        return back()->with('success', 'Kategori transaksi berhasil dinonaktifkan.');
    }
}
