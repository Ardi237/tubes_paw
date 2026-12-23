<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransactionCategory;
use App\Services\FinancePostingService;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    // 1. Tampilkan riwayat transaksi
    public function index()
    {
        // Relasi 'details' sudah benar sesuai Model
        $transactions = \App\Models\Transaction::with('details')->get();
        return response()->json($transactions);
    }

    // 2. Simpan transaksi manual
    public function store(Request $request, FinancePostingService $service)
    {
        $request->validate([
            'transaction_type_id'     => 'required',
            'transaction_categories_id' => 'required', // DISESUAIKAN
            'transaction_date'        => 'required|date', // DISESUAIKAN
            'details'                 => 'required|array|min:1',
            'details.*.account_id'    => 'required',
        ]);

        // SYARAT 1: Kategori harus sesuai dengan jenis transaksi
        $category = TransactionCategory::findOrFail($request->transaction_categories_id);
        if ($category->transaction_type_id != $request->transaction_type_id) {
            return response()->json([
                'message' => 'Gagal: Kategori tidak sesuai dengan Jenis Transaksi yang dipilih!'
            ], 422);
        }

        // SYARAT 2: money_in / money_out
        foreach ($request->details as $detail) {
            $in  = $detail['money_in'] ?? 0;
            $out = $detail['money_out'] ?? 0;
            if (($in > 0 && $out > 0) || ($in == 0 && $out == 0)) {
                return response()->json([
                    'message' => 'Gagal: Isi tepat salah satu (money_in ATAU money_out)!'
                ], 422);
            }
        }

        try {
            // Panggil kontrak Service
            $transaction = $service->post(
                [
                    'transaction_number'        => 'TRX-' . strtoupper(Str::random(8)), // Generate otomatis
                    'transaction_type_id'       => $request->transaction_type_id,
                    'transaction_categories_id' => $request->transaction_categories_id, // DISESUAIKAN
                    'transaction_date'          => $request->transaction_date,          // DISESUAIKAN
                    'description'               => $request->description ?? null,
                ],
                $request->details
            );

            return response()->json([
                'message' => 'Transaksi berhasil disimpan!',
                'data'    => $transaction
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal menyimpan transaksi ke database',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}