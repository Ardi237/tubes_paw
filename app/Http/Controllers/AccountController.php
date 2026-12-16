<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Account;
use App\Models\AccountBalance;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function index()
    {
        $accounts = Account::with('accountType', 'balance')
                           ->where('is_active', true)
                           ->get();
        return response()->json($accounts);
    }

    public function store(Request $request)
    {
        $request->validate([
            'account_type_id' => 'required|exists:account_type,account_type_id',
            'account_name'    => 'required|unique:account,account_name',
            'account_number'  => 'required|unique:account,account_number',
            'user_id'         => 'required',
            'saldo_awal'      => 'required|numeric'
        ]);

        return DB::transaction(function () use ($request) {
            $account = Account::create([
                'account_type_id' => $request->account_type_id,
                'account_name'    => $request->account_name,
                'account_number'  => $request->account_number,
                'user_id'         => $request->user_id,
                'is_active'       => true,
            ]);

            AccountBalance::create([
                'account_id'      => $account->account_id,
                'current_balance' => $request->saldo_awal, // <-- diperbaiki
            ]);

            return response()->json([
                'message' => 'Akun dan Saldo berhasil dibuat!',
                'data'    => $account
            ], 201);
        });
    }

    public function update(Request $request, string $id)
    {
        $account = Account::findOrFail($id);

        $validated = $request->validate([
            'account_type_id' => 'sometimes|exists:account_type,account_type_id',
            'account_name'    => 'sometimes|unique:account,account_name,' . $account->account_id . ',account_id',
            'account_number'  => 'sometimes|unique:account,account_number,' . $account->account_id . ',account_id',
            'user_id'         => 'sometimes',
            'is_active'       => 'sometimes|boolean',
        ]);

        $account->update($validated);

        return response()->json([
            'message' => 'Akun berhasil diupdate',
            'data'    => $account
        ]);
    }

    public function destroy(string $id)
    {
        $account = Account::findOrFail($id);
        $account->update(['is_active' => false]);

        return response()->json([
            'message' => 'Akun berhasil dinonaktifkan (is_active = false).'
        ]);
    }
}