<?php

namespace App\Http\Controllers;

use App\Models\AccountType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountTypeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            AccountType::query()->orderBy('account_type_name')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'account_type_code' => ['required', 'string', 'max:20', 'unique:account_type,account_type_code'],
            'account_type_name' => ['required', 'string', 'max:30', 'unique:account_type,account_type_name'],
        ]);

        $accountType = AccountType::query()->create([
            ...$validated,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Jenis akun berhasil dibuat.',
            'data' => $accountType,
        ], 201);
    }

    public function show(AccountType $accountType): JsonResponse
    {
        return response()->json($accountType->load('accounts'));
    }

    public function update(Request $request, AccountType $accountType): JsonResponse
    {
        $validated = $request->validate([
            'account_type_code' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('account_type', 'account_type_code')
                    ->ignore($accountType->account_type_id, 'account_type_id'),
            ],
            'account_type_name' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('account_type', 'account_type_name')
                    ->ignore($accountType->account_type_id, 'account_type_id'),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $accountType->update($validated);

        return response()->json([
            'message' => 'Jenis akun berhasil diperbarui.',
            'data' => $accountType->fresh(),
        ]);
    }

    public function destroy(AccountType $accountType): JsonResponse
    {
        $accountType->update(['is_active' => false]);

        return response()->json([
            'message' => 'Jenis akun berhasil dinonaktifkan.',
        ]);
    }
}
