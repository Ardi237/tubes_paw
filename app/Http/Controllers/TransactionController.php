<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Services\FinancePostingService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function index(): JsonResponse
    {
        $transactions = Transaction::query()
            ->with(['transactionType', 'transactionCategory', 'details.account'])
            ->latest('transaction_date')
            ->paginate(25);

        return response()->json($transactions);
    }

    public function store(Request $request, FinancePostingService $service): JsonResponse
    {
        $validated = $request->validate([
            'transaction_type_id' => [
                'required',
                'integer',
                Rule::exists('transaction_type', 'transaction_type_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'transaction_categories_id' => [
                'required',
                'integer',
                Rule::exists('transaction_categories', 'transaction_categories_id')
                    ->where(fn (Builder $query) => $query
                        ->where('is_active', true)
                        ->where('is_system', false)),
            ],
            'transaction_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.account_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('account', 'account_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'details.*.money_in' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01'],
            'details.*.money_out' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01'],
            'details.*.description' => ['nullable', 'string'],
        ]);

        $category = TransactionCategory::query()
            ->whereKey($validated['transaction_categories_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if ((int) $category->transaction_type_id !== (int) $validated['transaction_type_id']) {
            throw ValidationException::withMessages([
                'transaction_categories_id' => 'Kategori tidak sesuai dengan jenis transaksi.',
            ]);
        }

        foreach ($validated['details'] as $index => $detail) {
            $hasMoneyIn = array_key_exists('money_in', $detail) && $detail['money_in'] !== null;
            $hasMoneyOut = array_key_exists('money_out', $detail) && $detail['money_out'] !== null;

            if ($hasMoneyIn === $hasMoneyOut) {
                throw ValidationException::withMessages([
                    "details.$index.money_in" => 'Isi tepat salah satu dari money_in atau money_out.',
                ]);
            }
        }

        $transaction = $service->post([
            'transaction_number' => 'TRX-'.Str::upper((string) Str::ulid()),
            'transaction_type_id' => $validated['transaction_type_id'],
            'transaction_categories_id' => $validated['transaction_categories_id'],
            'created_by_user_id' => (int) Auth::id(),
            'source_type' => 'manual',
            'transaction_date' => $validated['transaction_date'],
            'description' => $validated['description'] ?? null,
        ], $validated['details']);

        return response()->json([
            'message' => 'Transaksi berhasil disimpan.',
            'data' => $transaction,
        ], 201);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        return response()->json(
            $transaction->load(['transactionType', 'transactionCategory', 'details.account'])
        );
    }
}
