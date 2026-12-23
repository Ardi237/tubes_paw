<?php

namespace App\Http\Controllers;

use App\Models\TransactionCategory;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = TransactionCategory::query()
            ->with('transactionType')
            ->orderBy('transaction_categories_name')
            ->get();

        return response()->json($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'transaction_type_id' => [
                'required',
                'integer',
                Rule::exists('transaction_type', 'transaction_type_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'transaction_categories_code' => [
                'required',
                'string',
                'max:20',
                'unique:transaction_categories,transaction_categories_code',
            ],
            'transaction_categories_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('transaction_categories', 'transaction_categories_name')
                    ->where('transaction_type_id', $request->integer('transaction_type_id')),
            ],
        ]);

        $category = TransactionCategory::query()->create([
            ...$validated,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Kategori transaksi berhasil dibuat.',
            'data' => $category->load('transactionType'),
        ], 201);
    }

    public function show(TransactionCategory $transactionCategory): JsonResponse
    {
        return response()->json(
            $transactionCategory->load('transactionType')
        );
    }

    public function update(Request $request, TransactionCategory $transactionCategory): JsonResponse
    {
        if ($transactionCategory->is_system || $transactionCategory->transactions()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Kategori sistem atau kategori yang sudah dipakai tidak dapat diubah.',
            ]);
        }

        $transactionTypeId = $request->integer(
            'transaction_type_id',
            $transactionCategory->transaction_type_id
        );

        $validated = $request->validate([
            'transaction_type_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('transaction_type', 'transaction_type_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'transaction_categories_code' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('transaction_categories', 'transaction_categories_code')
                    ->ignore($transactionCategory->transaction_categories_id, 'transaction_categories_id'),
            ],
            'transaction_categories_name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('transaction_categories', 'transaction_categories_name')
                    ->where('transaction_type_id', $transactionTypeId)
                    ->ignore($transactionCategory->transaction_categories_id, 'transaction_categories_id'),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $transactionCategory->update($validated);

        return response()->json([
            'message' => 'Kategori transaksi berhasil diperbarui.',
            'data' => $transactionCategory->fresh()->load('transactionType'),
        ]);
    }

    public function destroy(TransactionCategory $transactionCategory): JsonResponse
    {
        if ($transactionCategory->is_system) {
            throw ValidationException::withMessages([
                'category' => 'Kategori sistem tidak dapat dinonaktifkan.',
            ]);
        }

        $transactionCategory->update(['is_active' => false]);

        return response()->json([
            'message' => 'Kategori transaksi berhasil dinonaktifkan.',
        ]);
    }
}
