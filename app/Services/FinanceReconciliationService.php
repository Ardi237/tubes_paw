<?php

namespace App\Services;

use App\Models\Account;
use Illuminate\Support\Collection;

class FinanceReconciliationService
{
    public function reconcile(): Collection
    {
        return Account::query()
            ->with(['balance', 'transactionDetails' => fn ($query) => $query->orderBy('transaction_detail_id')])
            ->orderBy('account_name')
            ->get()
            ->map(function (Account $account): object {
                $issues = [];
                $previousAfterCents = null;

                foreach ($account->transactionDetails as $detail) {
                    $beforeCents = $this->toCents($detail->balance_before);
                    $moneyInCents = $this->toCents($detail->money_in);
                    $moneyOutCents = $this->toCents($detail->money_out);
                    $afterCents = $this->toCents($detail->balance_after);

                    if ($afterCents !== $beforeCents + $moneyInCents - $moneyOutCents) {
                        $issues[] = "Detail {$detail->transaction_detail_id}: perhitungan saldo tidak cocok.";
                    }

                    if ($previousAfterCents !== null && $beforeCents !== $previousAfterCents) {
                        $issues[] = "Detail {$detail->transaction_detail_id}: saldo awal tidak meneruskan saldo sebelumnya.";
                    }

                    $previousAfterCents = $afterCents;
                }

                $actualCents = $this->toCents($account->balance?->current_balance);
                $expectedCents = $previousAfterCents ?? $actualCents;

                if ($account->balance === null) {
                    $issues[] = 'Akun tidak memiliki baris saldo.';
                } elseif ($actualCents !== $expectedCents) {
                    $issues[] = 'Saldo akun tidak sama dengan saldo akhir audit trail.';
                }

                return (object) [
                    'account' => $account,
                    'is_consistent' => $issues === [],
                    'issues' => $issues,
                    'detail_count' => $account->transactionDetails->count(),
                    'expected_balance' => $this->fromCents($expectedCents),
                    'actual_balance' => $this->fromCents($actualCents),
                ];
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
