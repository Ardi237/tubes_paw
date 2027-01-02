<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinancePostingService
{
    public function post(array $header, array $details): Transaction
    {
        return DB::transaction(function () use ($header, $details): Transaction {
            $transaction = Transaction::query()->create($header);

            $orderedDetails = collect($details)
                ->sortBy(fn (array $detail) => (int) ($detail['account_id'] ?? 0))
                ->values();

            foreach ($orderedDetails as $index => $detail) {
                $moneyInCents = $this->toCents($detail['money_in'] ?? 0);
                $moneyOutCents = $this->toCents($detail['money_out'] ?? 0);

                if (($moneyInCents > 0) === ($moneyOutCents > 0)) {
                    throw ValidationException::withMessages([
                        "details.$index.money_in" => 'Isi tepat salah satu dari money_in atau money_out.',
                    ]);
                }

                $accountId = $detail['account_id'] ?? null;

                // Akun bersifat opsional; jika diisi harus akun yang masih aktif.
                if ($accountId !== null && ! Account::query()->whereKey($accountId)->where('is_active', true)->exists()) {
                    throw ValidationException::withMessages([
                        "details.$index.account_id" => 'Akun aktif tidak ditemukan.',
                    ]);
                }

                TransactionDetail::query()->create([
                    'transaction_id' => $transaction->transaction_id,
                    'account_id' => $accountId,
                    'money_in' => $this->fromCents($moneyInCents),
                    'money_out' => $this->fromCents($moneyOutCents),
                    'description' => $detail['description'] ?? null,
                ]);
            }

            return $transaction->load(['transactionType', 'transactionCategory', 'details.account']);
        });
    }

    private function toCents(int|float|string|null $amount): int
    {
        return (int) round((float) ($amount ?? 0) * 100);
    }

    private function fromCents(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }
}
