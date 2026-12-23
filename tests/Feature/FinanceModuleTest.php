<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\AccountType;
use App\Models\SysUser;
use App\Models\TransactionCategory;
use App\Models\TransactionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinanceModuleTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'owner'): SysUser
    {
        return SysUser::query()->create([
            'username' => $role.'-finance',
            'no_telepon' => '080000000001',
            'email' => $role.'-finance@example.com',
            'password' => Hash::make('password'),
            'hak_akses' => $role,
            'is_active' => true,
        ]);
    }

    private function authenticateOwner(): SysUser
    {
        $owner = $this->user();
        Sanctum::actingAs($owner);

        return $owner;
    }

    private function fixture(): array
    {
        $owner = $this->authenticateOwner();
        $accountType = AccountType::query()->create([
            'account_type_code' => 'CASH',
            'account_type_name' => 'Kas',
            'is_active' => true,
        ]);
        $account = Account::query()->create([
            'account_type_id' => $accountType->account_type_id,
            'account_name' => 'Kas Utama',
            'account_number' => 'ACC-001',
            'user_id' => $owner->user_id,
            'is_active' => true,
        ]);
        AccountBalance::query()->create([
            'account_id' => $account->account_id,
            'current_balance' => 100,
        ]);
        $type = TransactionType::query()->create([
            'transaction_type_code' => 'IN',
            'transaction_type_name' => 'Pemasukan',
            'is_active' => true,
        ]);
        $category = TransactionCategory::query()->create([
            'transaction_type_id' => $type->transaction_type_id,
            'transaction_categories_code' => 'SALES',
            'transaction_categories_name' => 'Penjualan',
            'is_active' => true,
        ]);

        return compact('owner', 'accountType', 'account', 'type', 'category');
    }

    public function test_finance_api_requires_authentication(): void
    {
        $this->getJson('/api/accounts')->assertUnauthorized();
    }

    public function test_finance_api_rejects_non_owner(): void
    {
        Sanctum::actingAs($this->user('karywan'));

        $this->getJson('/api/accounts')->assertForbidden();
    }

    public function test_owner_can_create_required_master_data(): void
    {
        $this->authenticateOwner();

        $accountType = $this->postJson('/api/account-types', [
            'account_type_code' => 'CASH',
            'account_type_name' => 'Kas',
        ])->assertCreated()->json('data');

        $transactionType = $this->postJson('/api/transaction-types', [
            'transaction_type_code' => 'IN',
            'transaction_type_name' => 'Pemasukan',
        ])->assertCreated()->json('data');

        $this->assertDatabaseHas('account_type', [
            'account_type_id' => $accountType['account_type_id'],
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('transaction_type', [
            'transaction_type_id' => $transactionType['transaction_type_id'],
            'is_active' => true,
        ]);
    }

    public function test_account_creation_also_creates_one_balance(): void
    {
        $owner = $this->authenticateOwner();
        $accountType = AccountType::query()->create([
            'account_type_code' => 'BANK',
            'account_type_name' => 'Bank',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/accounts', [
            'account_type_id' => $accountType->account_type_id,
            'account_name' => 'Bank Operasional',
            'account_number' => 'BANK-001',
            'user_id' => $owner->user_id,
            'saldo_awal' => 250000.50,
        ])->assertCreated();

        $accountId = $response->json('data.account_id');

        $this->assertDatabaseHas('account_balance', [
            'account_id' => $accountId,
            'current_balance' => 250000.50,
        ]);
        $this->assertSame(1, AccountBalance::query()->where('account_id', $accountId)->count());
    }

    public function test_category_uses_current_schema_and_matching_type(): void
    {
        $this->authenticateOwner();
        $type = TransactionType::query()->create([
            'transaction_type_code' => 'OUT',
            'transaction_type_name' => 'Pengeluaran',
            'is_active' => true,
        ]);

        $this->postJson('/api/transaction-categories', [
            'transaction_type_id' => $type->transaction_type_id,
            'transaction_categories_code' => 'OPS',
            'transaction_categories_name' => 'Operasional',
        ])->assertCreated();

        $this->assertDatabaseHas('transaction_categories', [
            'transaction_type_id' => $type->transaction_type_id,
            'transaction_categories_code' => 'OPS',
            'transaction_categories_name' => 'Operasional',
        ]);
    }

    public function test_valid_posting_updates_balance_and_writes_audit_trail(): void
    {
        $fixture = $this->fixture();

        $this->postJson('/api/transactions', [
            'transaction_type_id' => $fixture['type']->transaction_type_id,
            'transaction_categories_id' => $fixture['category']->transaction_categories_id,
            'transaction_date' => '2026-12-16 10:00:00',
            'details' => [[
                'account_id' => $fixture['account']->account_id,
                'money_in' => 50.25,
            ]],
        ])->assertCreated();

        $this->assertDatabaseHas('account_balance', [
            'account_id' => $fixture['account']->account_id,
            'current_balance' => 150.25,
        ]);
        $this->assertDatabaseHas('transaction_details', [
            'account_id' => $fixture['account']->account_id,
            'balance_before' => 100,
            'money_in' => 50.25,
            'money_out' => 0,
            'balance_after' => 150.25,
        ]);
    }

    public function test_negative_or_double_sided_amount_is_rejected(): void
    {
        $fixture = $this->fixture();
        $base = [
            'transaction_type_id' => $fixture['type']->transaction_type_id,
            'transaction_categories_id' => $fixture['category']->transaction_categories_id,
            'transaction_date' => '2026-12-16 10:00:00',
        ];

        $this->postJson('/api/transactions', $base + [
            'details' => [[
                'account_id' => $fixture['account']->account_id,
                'money_in' => -50,
            ]],
        ])->assertUnprocessable();

        $this->postJson('/api/transactions', $base + [
            'details' => [[
                'account_id' => $fixture['account']->account_id,
                'money_in' => 50,
                'money_out' => 10,
            ]],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => $fixture['account']->account_id,
            'current_balance' => 100,
        ]);
    }

    public function test_category_must_match_transaction_type(): void
    {
        $fixture = $this->fixture();
        $otherType = TransactionType::query()->create([
            'transaction_type_code' => 'OUT',
            'transaction_type_name' => 'Pengeluaran',
            'is_active' => true,
        ]);

        $this->postJson('/api/transactions', [
            'transaction_type_id' => $otherType->transaction_type_id,
            'transaction_categories_id' => $fixture['category']->transaction_categories_id,
            'transaction_date' => '2026-12-16 10:00:00',
            'details' => [[
                'account_id' => $fixture['account']->account_id,
                'money_out' => 10,
            ]],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_posting_to_inactive_account_is_rejected_without_partial_data(): void
    {
        $fixture = $this->fixture();
        $fixture['account']->update(['is_active' => false]);

        $this->postJson('/api/transactions', [
            'transaction_type_id' => $fixture['type']->transaction_type_id,
            'transaction_categories_id' => $fixture['category']->transaction_categories_id,
            'transaction_date' => '2026-12-16 10:00:00',
            'details' => [[
                'account_id' => $fixture['account']->account_id,
                'money_in' => 50,
            ]],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => $fixture['account']->account_id,
            'current_balance' => 100,
        ]);
    }
}
