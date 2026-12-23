<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\TransactionDetail;
use App\Models\TransactionReversal;
use App\Models\TransactionType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinanceReversalService
{
    public function __construct(
        protected FinancePostingService $financePostingService
    ) {}

    public function reverse(Transaction $transaction, int $userId, string $reason): TransactionReversal
    {
        return DB::transaction(function () use ($transaction, $userId, $reason): TransactionReversal {
            $original = Transaction::query()
                ->whereKey($transaction->transaction_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($original->source_type !== 'manual') {
                throw ValidationException::withMessages([
                    'transaction' => 'Hanya transaksi manual yang dapat dibalik dari modul keuangan.',
                ]);
            }

            if (TransactionReversal::query()->where('original_transaction_id', $original->transaction_id)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi ini sudah pernah dibalik.',
                ]);
            }

            $details = TransactionDetail::query()
                ->where('transaction_id', $original->transaction_id)
                ->orderBy('account_id')
                ->orderBy('transaction_detail_id')
                ->lockForUpdate()
                ->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi tidak memiliki detail yang dapat dibalik.',
                ]);
            }

            $originalType = TransactionType::query()->findOrFail($original->transaction_type_id);
            $reversalTypeCode = $originalType->transaction_type_code === 'IN' ? 'OUT' : 'IN';
            $reversalCategoryCode = $reversalTypeCode === 'IN' ? 'REVERSAL_IN' : 'REVERSAL_OUT';
            $reversalType = TransactionType::query()
                ->where('transaction_type_code', $reversalTypeCode)
                ->where('is_active', true)
                ->firstOrFail();
            $reversalCategory = TransactionCategory::query()
                ->where('transaction_type_id', $reversalType->transaction_type_id)
                ->where('transaction_categories_code', $reversalCategoryCode)
                ->where('is_active', true)
                ->firstOrFail();

            $reversalDetails = $details->map(function (TransactionDetail $detail) use ($reason): array {
                $moneyIn = (float) $detail->money_in;
                $moneyOut = (float) $detail->money_out;

                return [
                    'account_id' => $detail->account_id,
                    'money_in' => $moneyOut > 0 ? $moneyOut : null,
                    'money_out' => $moneyIn > 0 ? $moneyIn : null,
                    'description' => 'Reversal: '.$reason,
                ];
            })->all();

            $reversalTransaction = $this->financePostingService->post([
                'transaction_number' => 'TRX-REV-'.Str::upper((string) Str::ulid()),
                'transaction_type_id' => $reversalType->transaction_type_id,
                'transaction_categories_id' => $reversalCategory->transaction_categories_id,
                'created_by_user_id' => $userId,
                'source_type' => 'reversal',
                'transaction_date' => now(),
                'description' => 'Reversal '.$original->transaction_number,
            ], $reversalDetails);

            return TransactionReversal::query()->create([
                'original_transaction_id' => $original->transaction_id,
                'reversal_transaction_id' => $reversalTransaction->transaction_id,
                'performed_by_user_id' => $userId,
                'reason' => $reason,
            ])->load(['originalTransaction', 'reversalTransaction', 'performedBy']);
        }, 3);
    }
}
