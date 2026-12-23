<?php

namespace App\Http\Controllers;

use App\Models\TransactionType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionTypeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            TransactionType::query()->orderBy('transaction_type_name')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'transaction_type_code' => ['required', 'string', 'max:20', 'unique:transaction_type,transaction_type_code'],
            'transaction_type_name' => ['required', 'string', 'max:30', 'unique:transaction_type,transaction_type_name'],
        ]);

        $transactionType = TransactionType::query()->create([
            ...$validated,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Jenis transaksi berhasil dibuat.',
            'data' => $transactionType,
        ], 201);
    }

    public function show(TransactionType $transactionType): JsonResponse
    {
        return response()->json($transactionType->load('categories'));
    }

    public function update(Request $request, TransactionType $transactionType): JsonResponse
    {
        if ($transactionType->categories()->exists() || $transactionType->transactions()->exists()) {
            throw ValidationException::withMessages([
                'transaction_type' => 'Jenis transaksi yang sudah dipakai tidak dapat diubah.',
            ]);
        }

        $validated = $request->validate([
            'transaction_type_code' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('transaction_type', 'transaction_type_code')
                    ->ignore($transactionType->transaction_type_id, 'transaction_type_id'),
            ],
            'transaction_type_name' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('transaction_type', 'transaction_type_name')
                    ->ignore($transactionType->transaction_type_id, 'transaction_type_id'),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $transactionType->update($validated);

        return response()->json([
            'message' => 'Jenis transaksi berhasil diperbarui.',
            'data' => $transactionType->fresh(),
        ]);
    }

    public function destroy(TransactionType $transactionType): JsonResponse
    {
        if ($transactionType->categories()->exists() || $transactionType->transactions()->exists()) {
            throw ValidationException::withMessages([
                'transaction_type' => 'Jenis transaksi yang sudah dipakai tidak dapat dinonaktifkan.',
            ]);
        }

        $transactionType->update(['is_active' => false]);

        return response()->json([
            'message' => 'Jenis transaksi berhasil dinonaktifkan.',
        ]);
    }
}
