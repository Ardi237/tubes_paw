<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Account;
use App\Models\AccountBalance;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    // 1. Menampilkan semua akun yang masih aktif
    public function index()
    {
        $accounts = Account::with('accountType', 'balance')->where('is_active', true)->get();
        return response()->json($accounts);
    }

    // 2. Menyimpan akun baru + otomatis bikin saldo awal (Syarat: 1 account = 1 balance)
    public function store(Request $request)
    {
        // Validasi Unik (Syarat CRUD)
        $request->validate([
            'account_type_id' => 'required|exists:account_type,account_type_id',
            'account_name'    => 'required|unique:account,account_name',
            'account_number'  => 'required|unique:account,account_number',
            'user_id'         => 'required',
            'saldo_awal'      => 'required|numeric'
        ]);

        // DB Transaction biar aman kalau ada error di tengah jalan
        return DB::transaction(function () use ($request) {
            
            $account = Account::create([
                'account_type_id' => $request->account_type_id,
                'account_name'    => $request->account_name,
                'account_number'  => $request->account_number,
                'user_id'         => $request->user_id,
                'is_active'       => true,
            ]);

            // Otomatis bikin saldo awal
            AccountBalance::create([
                'account_id' => $account->account_id,
                'balance'    => $request->saldo_awal
            ]);

            return response()->json([
                'message' => 'Akun dan Saldo berhasil dibuat!', 
                'data' => $account
            ], 201);
        });
    }

    // 3. Update Akun (Opsional, buat melengkapi CRUD)
    public function update(Request $request, string $id)
    {
        $account = Account::findOrFail($id);
        $account->update($request->all());
        return response()->json(['message' => 'Akun berhasil diupdate', 'data' => $account]);
    }

    // 4. Soft Delete (Syarat: Gunakan is_active)
    public function destroy(string $id)
    {
        $account = Account::findOrFail($id);
        
        // Jangan dihapus, tapi nonaktifkan
        $account->update(['is_active' => false]);

        return response()->json(['message' => 'Akun berhasil dinonaktifkan (is_active = false).']);
    }
}