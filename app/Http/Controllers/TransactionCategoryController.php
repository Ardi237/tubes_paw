<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\TransactionCategory;

class TransactionCategoryController extends Controller
{
    // 1. Tampilkan semua kategori yang aktif
    public function index()
    {
        $categories = TransactionCategory::with('transactionType')
                        ->where('is_active', true)
                        ->get();
        return response()->json($categories);
    }

    // 2. Simpan kategori baru (Validasi Unik per jenis transaksi)
    public function store(Request $request)
    {
        $request->validate([
            'transaction_type_id' => 'required|exists:transaction_type,transaction_type_id',
            'category_name'       => [
                'required',
                Rule::unique('transaction_category', 'category_name')
                    ->where('transaction_type_id', $request->transaction_type_id),
            ],
        ]);

        $category = TransactionCategory::create([
            'transaction_type_id' => $request->transaction_type_id,
            'category_name'       => $request->category_name,
            'is_active'           => true,
        ]);

        return response()->json([
            'message' => 'Kategori transaksi berhasil dibuat!',
            'data'    => $category
        ], 201);
    }

    // 3. Update Kategori (dengan validasi unik & is_active)
    public function update(Request $request, string $id)
    {
        $category = TransactionCategory::findOrFail($id);

        $validated = $request->validate([
            'transaction_type_id' => 'sometimes|exists:transaction_type,transaction_type_id',
            'category_name'       => [
                'sometimes',
                'required',
                Rule::unique('transaction_category', 'category_name')
                    ->where('transaction_type_id', $request->transaction_type_id ?? $category->transaction_type_id)
                    ->ignore($category->category_id, 'category_id'),
            ],
            'is_active'           => 'sometimes|boolean',
        ]);

        $category->update($validated);

        return response()->json([
            'message' => 'Kategori berhasil diupdate',
            'data'    => $category
        ]);
    }

    // 4. Soft Delete (Syarat: Gunakan is_active)
    public function destroy(string $id)
    {
        $category = TransactionCategory::findOrFail($id);
        
        $category->update(['is_active' => false]);

        return response()->json([
            'message' => 'Kategori berhasil dinonaktifkan (is_active = false).'
        ]);
    }
}