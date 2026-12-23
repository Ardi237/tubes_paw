<?php

namespace App\Services;

use App\Models\AccountBalance;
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
                ->sortBy(fn (array $detail) => (int) $detail['account_id'])
                ->values();

            foreach ($orderedDetails as $index => $detail) {
                $moneyInCents = $this->toCents($detail['money_in'] ?? 0);
                $moneyOutCents = $this->toCents($detail['money_out'] ?? 0);

                if (($moneyInCents > 0) === ($moneyOutCents > 0)) {
                    throw ValidationException::withMessages([
                        "details.$index.money_in" => 'Isi tepat salah satu dari money_in atau money_out.',
                    ]);
                }

                $balance = AccountBalance::query()
                    ->where('account_id', $detail['account_id'])
                    ->whereHas('account', fn ($query) => $query->where('is_active', true))
                    ->lockForUpdate()
                    ->first();

                if (! $balance) {
                    throw ValidationException::withMessages([
                        "details.$index.account_id" => 'Akun aktif beserta saldo tidak ditemukan.',
                    ]);
                }

                $balanceBeforeCents = $this->toCents($balance->current_balance);
                $balanceAfterCents = $balanceBeforeCents + $moneyInCents - $moneyOutCents;

                if ($balanceAfterCents < 0) {
                    throw ValidationException::withMessages([
                        "details.$index.money_out" => 'Saldo akun tidak cukup untuk transaksi ini.',
                    ]);
                }

                TransactionDetail::query()->create([
                    'transaction_id' => $transaction->transaction_id,
                    'account_id' => $detail['account_id'],
                    'money_in' => $this->fromCents($moneyInCents),
                    'money_out' => $this->fromCents($moneyOutCents),
                    'balance_before' => $this->fromCents($balanceBeforeCents),
                    'balance_after' => $this->fromCents($balanceAfterCents),
                    'description' => $detail['description'] ?? null,
                ]);

                $balance->update([
                    'current_balance' => $this->fromCents($balanceAfterCents),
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
