<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\AccountBalance;
use Illuminate\Support\Facades\DB;

class FinancePostingService
{
    public function post(array $header, array $details)
    {
        return DB::transaction(function () use ($header, $details) {
            $transaction = Transaction::create($header);

            foreach ($details as $detail) {
                $balance = AccountBalance::where('account_id', $detail['account_id'])
                                         ->lockForUpdate()
                                         ->firstOrFail();

                $balanceBefore = $balance->current_balance; // <-- diubah
                $moneyIn  = $detail['money_in'] ?? 0;
                $moneyOut = $detail['money_out'] ?? 0;
                $balanceAfter = $balanceBefore + $moneyIn - $moneyOut;

                TransactionDetail::create([
                    'transaction_id' => $transaction->transaction_id,
                    'account_id'     => $detail['account_id'],
                    'money_in'       => $moneyIn ?: null,
                    'money_out'      => $moneyOut ?: null,
                    'balance_before' => $balanceBefore,
                    'balance_after'  => $balanceAfter,
                ]);

                $balance->update(['current_balance' => $balanceAfter]); // <-- diubah
            }

            return $transaction->load('details');
        });
    }
}