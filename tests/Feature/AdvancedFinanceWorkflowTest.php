<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\SysUser;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\TransactionReversal;
use App\Models\TransactionType;
use App\Services\FinancePostingService;
use App\Services\FinanceReconciliationService;
use App\Services\ManualFinanceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class AdvancedFinanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->seed(DatabaseSeeder::class);

        return [
            'owner' => SysUser::query()->where('username', 'owner')->firstOrFail(),
            'account' => Account::query()->where('account_name', 'Kas Utama')->firstOrFail(),
        ];
    }

    private function manualCategory(string $typeCode, string $code): TransactionCategory
    {
        $type = TransactionType::query()->where('transaction_type_code', $typeCode)->firstOrFail();

        return TransactionCategory::query()->create([
            'transaction_type_id' => $type->transaction_type_id,
            'transaction_categories_code' => $code,
            'transaction_categories_name' => 'Kategori '.$code,
            'is_active' => true,
            'is_system' => false,
        ]);
    }

    private function postManual(SysUser $owner, Account $account, TransactionCategory $category, string $amount = '100.00'): Transaction
    {
        return app(ManualFinanceService::class)->post([
            'transaction_type_id' => $category->transaction_type_id,
            'transaction_categories_id' => $category->transaction_categories_id,
            'account_id' => $account->account_id,
            'transaction_date' => '2026-12-23 18:00:00',
            'amount' => $amount,
            'description' => 'Transaksi manual test',
        ], $owner->user_id);
    }

    public function test_owner_can_post_manual_income_and_expense_from_web_ui(): void
    {
        ['owner' => $owner, 'account' => $account] = $this->fixture();
        $income = $this->manualCategory('IN', 'MANUAL_IN');
        $expense = $this->manualCategory('OUT', 'MANUAL_OUT');

        $this->actingAs($owner)->post(route('finance.transactions.store'), [
            'transaction_type_id' => $income->transaction_type_id,
            'transaction_categories_id' => $income->transaction_categories_id,
            'account_id' => $account->account_id,
            'transaction_date' => '2026-12-23 18:00:00',
            'amount' => '250.50',
            'description' => 'Pendapatan lainnya',
        ])->assertRedirect();

        $incomeTransaction = Transaction::query()->where('description', 'Pendapatan lainnya')->firstOrFail();
        $this->assertSame('manual', $incomeTransaction->source_type);
        $this->assertSame($owner->user_id, $incomeTransaction->created_by_user_id);
        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $incomeTransaction->transaction_id,
            'money_in' => 250.50,
            'money_out' => 0,
            'balance_after' => 10000250.50,
        ]);

        $this->post(route('finance.transactions.store'), [
            'transaction_type_id' => $expense->transaction_type_id,
            'transaction_categories_id' => $expense->transaction_categories_id,
            'account_id' => $account->account_id,
            'transaction_date' => '2026-12-23 18:30:00',
            'amount' => '50.25',
            'description' => 'Biaya lainnya',
        ])->assertRedirect();

        $this->assertSame('10000200.25', $account->balance->fresh()->current_balance);
        $this->get(route('finance.index'))
            ->assertOk()
            ->assertSee('Pendapatan lainnya')
            ->assertSee('Biaya lainnya');
    }

    public function test_manual_expense_above_balance_is_rejected_without_partial_data(): void
    {
        ['owner' => $owner, 'account' => $account] = $this->fixture();
        $category = $this->manualCategory('OUT', 'TOO_LARGE');

        $this->actingAs($owner)->post(route('finance.transactions.store'), [
            'transaction_type_id' => $category->transaction_type_id,
            'transaction_categories_id' => $category->transaction_categories_id,
            'account_id' => $account->account_id,
            'transaction_date' => '2026-12-23 18:00:00',
            'amount' => '10000001.00',
            'description' => 'Tidak boleh tersimpan',
        ])->assertSessionHasErrors('details.0.money_out');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_details', 0);
        $this->assertSame('10000000.00', $account->balance->fresh()->current_balance);
    }

    public function test_posted_transaction_and_detail_are_immutable(): void
    {
        ['owner' => $owner, 'account' => $account] = $this->fixture();
        $category = $this->manualCategory('IN', 'IMMUTABLE');
        $transaction = $this->postManual($owner, $account, $category);
        $detail = $transaction->details()->firstOrFail();

        try {
            $transaction->update(['description' => 'Diubah diam-diam']);
            $this->fail('Transaksi posted dapat diubah.');
        } catch (LogicException $exception) {
            $this->assertSame('Transaksi posted tidak dapat diubah.', $exception->getMessage());
        }

        try {
            $detail->delete();
            $this->fail('Detail transaksi dapat dihapus.');
        } catch (LogicException $exception) {
            $this->assertSame('Detail transaksi tidak dapat dihapus.', $exception->getMessage());
        }

        $this->assertSame('Transaksi manual test', $transaction->fresh()->description);
        $this->assertDatabaseCount('transaction_details', 1);
    }

    public function test_reversal_restores_balance_without_changing_original_and_cannot_repeat(): void
    {
        ['owner' => $owner, 'account' => $account] = $this->fixture();
        $category = $this->manualCategory('IN', 'REVERSIBLE');
        $original = $this->postManual($owner, $account, $category, '500.00');
        $originalSnapshot = $original->only([
            'transaction_number',
            'transaction_type_id',
            'transaction_categories_id',
            'transaction_date',
            'description',
        ]);

        $this->actingAs($owner)->post(route('finance.transactions.reverse', $original), [
            'reason' => 'Salah mencatat pemasukan',
        ])->assertRedirect();

        $reversal = TransactionReversal::query()->firstOrFail();
        $reversalTransaction = $reversal->reversalTransaction;

        $this->assertSame('reversal', $reversalTransaction->source_type);
        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $reversalTransaction->transaction_id,
            'money_in' => 0,
            'money_out' => 500,
        ]);
        $this->assertSame('10000000.00', $account->balance->fresh()->current_balance);
        $this->assertEquals($originalSnapshot, $original->fresh()->only(array_keys($originalSnapshot)));

        $this->post(route('finance.transactions.reverse', $original), [
            'reason' => 'Mencoba reversal kedua kali',
        ])->assertSessionHasErrors('transaction');

        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseCount('transaction_reversals', 1);
    }

    public function test_domain_transaction_cannot_be_reversed_from_finance(): void
    {
        ['owner' => $owner, 'account' => $account] = $this->fixture();
        $saleCategory = TransactionCategory::query()->where('transaction_categories_code', 'SALE')->firstOrFail();
        $saleType = $saleCategory->transactionType;
        $transaction = app(FinancePostingService::class)->post([
            'transaction_number' => 'TRX-DOMAIN-SALE',
            'transaction_type_id' => $saleType->transaction_type_id,
            'transaction_categories_id' => $saleCategory->transaction_categories_id,
            'created_by_user_id' => $owner->user_id,
            'source_type' => 'sale',
            'transaction_date' => '2026-12-23 18:00:00',
            'description' => 'Transaksi domain',
        ], [[
            'account_id' => $account->account_id,
            'money_in' => '100.00',
        ]]);

        $this->actingAs($owner)->post(route('finance.transactions.reverse', $transaction), [
            'reason' => 'Tidak boleh dari finance',
        ])->assertSessionHasErrors('transaction');

        $this->assertDatabaseCount('transaction_reversals', 0);
        $this->assertSame('10000100.00', $account->balance->fresh()->current_balance);
    }

    public function test_system_and_used_categories_are_protected(): void
    {
        ['owner' => $owner, 'account' => $account] = $this->fixture();
        $system = TransactionCategory::query()->where('transaction_categories_code', 'SALE')->firstOrFail();

        $this->actingAs($owner)->post(route('finance.categories.deactivate', $system))
            ->assertSessionHasErrors('category');
        $this->assertTrue($system->fresh()->is_active);

        $manual = $this->manualCategory('IN', 'USED_CATEGORY');
        $this->postManual($owner, $account, $manual);

        $this->put(route('finance.categories.update', $manual), [
            'transaction_type_id' => $manual->transaction_type_id,
            'transaction_categories_code' => 'CHANGED',
            'transaction_categories_name' => 'Diubah',
        ])->assertSessionHasErrors('category');

        $this->assertSame('USED_CATEGORY', $manual->fresh()->transaction_categories_code);
    }

    public function test_reconciliation_detects_a_corrupted_balance_without_fixing_it(): void
    {
        ['owner' => $owner, 'account' => $account] = $this->fixture();
        $category = $this->manualCategory('IN', 'RECONCILE');
        $this->postManual($owner, $account, $category, '100.00');

        $healthy = app(FinanceReconciliationService::class)->reconcile()->firstWhere('account.account_id', $account->account_id);
        $this->assertTrue($healthy->is_consistent);

        DB::table('account_balance')
            ->where('account_id', $account->account_id)
            ->update(['current_balance' => '999.00']);

        $broken = app(FinanceReconciliationService::class)->reconcile()->firstWhere('account.account_id', $account->account_id);
        $this->assertFalse($broken->is_consistent);
        $this->assertContains('Saldo akun tidak sama dengan saldo akhir audit trail.', $broken->issues);
        $this->assertSame('999.00', $account->balance->fresh()->current_balance);

        $this->actingAs($owner)
            ->get(route('finance.reconciliation'))
            ->assertOk()
            ->assertSee('Selisih');
    }

    public function test_advanced_finance_pages_are_owner_only(): void
    {
        $this->fixture();
        $karyawan = SysUser::query()->create([
            'username' => 'finance-karyawan',
            'no_telepon' => '080000000099',
            'email' => 'finance-karyawan@example.com',
            'password' => 'password',
            'hak_akses' => 'karywan',
            'is_active' => true,
        ]);

        $this->actingAs($karyawan)
            ->get(route('finance.transactions.create'))
            ->assertForbidden();
        $this->get(route('finance.categories.index'))->assertForbidden();
        $this->get(route('finance.reconciliation'))->assertForbidden();
    }
}
