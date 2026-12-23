<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountBalance;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(): JsonResponse
    {
        $accounts = Account::query()
            ->with(['accountType', 'balance'])
            ->orderBy('account_name')
            ->get();

        return response()->json($accounts);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'account_type_id' => [
                'required',
                'integer',
                Rule::exists('account_type', 'account_type_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'account_name' => ['required', 'string', 'max:100', 'unique:account,account_name'],
            'account_number' => ['nullable', 'string', 'max:50', 'unique:account,account_number'],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('sys_user', 'user_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'saldo_awal' => ['required', 'numeric', 'decimal:0,2'],
        ]);

        $account = DB::transaction(function () use ($validated): Account {
            $account = Account::query()->create([
                'account_type_id' => $validated['account_type_id'],
                'account_name' => $validated['account_name'],
                'account_number' => $validated['account_number'] ?? null,
                'user_id' => $validated['user_id'] ?? null,
                'is_active' => true,
            ]);

            AccountBalance::query()->create([
                'account_id' => $account->account_id,
                'current_balance' => $validated['saldo_awal'],
            ]);

            return $account;
        });

        return response()->json([
            'message' => 'Akun dan saldo awal berhasil dibuat.',
            'data' => $account->load(['accountType', 'balance']),
        ], 201);
    }

    public function show(Account $account): JsonResponse
    {
        return response()->json(
            $account->load(['accountType', 'balance', 'user'])
        );
    }

    public function update(Request $request, Account $account): JsonResponse
    {
        $validated = $request->validate([
            'account_type_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('account_type', 'account_type_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'account_name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('account', 'account_name')->ignore($account->account_id, 'account_id'),
            ],
            'account_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                Rule::unique('account', 'account_number')->ignore($account->account_id, 'account_id'),
            ],
            'user_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('sys_user', 'user_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $account->update($validated);

        return response()->json([
            'message' => 'Akun berhasil diperbarui.',
            'data' => $account->fresh()->load(['accountType', 'balance']),
        ]);
    }

    public function destroy(Account $account): JsonResponse
    {
        $account->update(['is_active' => false]);

        return response()->json([
            'message' => 'Akun berhasil dinonaktifkan.',
        ]);
    }
}
