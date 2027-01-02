<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\TransactionType;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManualFinanceService
{
    public function __construct(
        protected FinancePostingService $financePostingService
    ) {}

    public function post(array $data, int $userId): Transaction
    {
        $type = TransactionType::query()
            ->whereKey($data['transaction_type_id'])
            ->where('is_active', true)
            ->firstOrFail();
        $category = TransactionCategory::query()
            ->whereKey($data['transaction_categories_id'])
            ->where('is_active', true)
            ->where('is_system', false)
            ->firstOrFail();

        if ((int) $category->transaction_type_id !== (int) $type->transaction_type_id) {
            throw ValidationException::withMessages([
                'transaction_categories_id' => 'Kategori tidak sesuai dengan jenis transaksi.',
            ]);
        }

        if (! in_array($type->transaction_type_code, ['IN', 'OUT'], true)) {
            throw ValidationException::withMessages([
                'transaction_type_id' => 'Jenis transaksi manual harus berupa pemasukan atau pengeluaran.',
            ]);
        }

        $moneyField = $type->transaction_type_code === 'IN' ? 'money_in' : 'money_out';

        return $this->financePostingService->post([
            'transaction_number' => 'TRX-MAN-'.Str::upper((string) Str::ulid()),
            'transaction_type_id' => $type->transaction_type_id,
            'transaction_categories_id' => $category->transaction_categories_id,
            'created_by_user_id' => $userId,
            'source_type' => 'manual',
            'transaction_date' => $data['transaction_date'],
            'description' => $data['description'] ?? null,
        ], [[
            'account_id' => $data['account_id'] ?? null,
            $moneyField => $data['amount'],
            'description' => $data['description'] ?? null,
        ]]);
    }
}
