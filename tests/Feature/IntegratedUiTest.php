<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\AccountType;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SysUser;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\TransactionDetail;
use App\Models\TransactionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegratedUiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'owner'): SysUser
    {
        return SysUser::query()->create([
            'username' => $role.'-ui',
            'no_telepon' => '080000000005',
            'email' => $role.'-ui@example.com',
            'password' => 'password',
            'hak_akses' => $role,
            'is_active' => true,
        ]);
    }

    private function financeFixture(SysUser $owner): array
    {
        $accountType = AccountType::query()->create([
            'account_type_code' => 'CASH',
            'account_type_name' => 'Kas',
            'is_active' => true,
        ]);
        $account = Account::query()->create([
            'account_type_id' => $accountType->account_type_id,
            'account_name' => 'Kas UI',
            'account_number' => 'UI-001',
            'user_id' => $owner->user_id,
            'is_active' => true,
        ]);
        AccountBalance::query()->create([
            'account_id' => $account->account_id,
            'current_balance' => 75000,
        ]);
        $type = TransactionType::query()->create([
            'transaction_type_code' => 'OUT',
            'transaction_type_name' => 'Pengeluaran',
            'is_active' => true,
        ]);
        $category = TransactionCategory::query()->create([
            'transaction_type_id' => $type->transaction_type_id,
            'transaction_categories_code' => 'PURCHASE',
            'transaction_categories_name' => 'Pembelian Barang',
            'is_active' => true,
        ]);
        $transaction = Transaction::query()->create([
            'transaction_number' => 'TRX-UI-001',
            'transaction_type_id' => $type->transaction_type_id,
            'transaction_categories_id' => $category->transaction_categories_id,
            'transaction_date' => '2026-12-23 10:00:00',
            'description' => 'Transaksi pengujian UI',
        ]);
        TransactionDetail::query()->create([
            'transaction_id' => $transaction->transaction_id,
            'account_id' => $account->account_id,
            'balance_before' => 100000,
            'money_in' => 0,
            'money_out' => 25000,
            'balance_after' => 75000,
            'description' => 'Pembayaran UI',
        ]);

        return compact('account', 'transaction');
    }

    public function test_finance_overview_requires_owner(): void
    {
        $this->get('/finance')->assertRedirect('/login');

        $this->actingAs($this->user('karywan'))
            ->get('/finance')
            ->assertForbidden();
    }

    public function test_owner_dashboard_and_finance_overview_show_integrated_data(): void
    {
        $owner = $this->user();
        $this->financeFixture($owner);
        Product::query()->create([
            'product_code' => 'UI-PRODUCT',
            'product_name' => 'Produk UI',
            'selling_price' => 10000,
            'product_type' => 'goods',
            'is_active' => true,
        ]);
        Supplier::query()->create([
            'supplier_code' => 'UI-SUPPLIER',
            'supplier_name' => 'Supplier UI',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/owner/dashboard')
            ->assertOk()
            ->assertSee('Total Produk')
            ->assertSee('Total Supplier')
            ->assertSee('Rp 75.000')
            ->assertSee('TRX-UI-001');

        $this->get('/finance')
            ->assertOk()
            ->assertSee('Ringkasan Keuangan')
            ->assertSee('Kas UI')
            ->assertSee('Rp 75.000')
            ->assertSee('Rp 25.000')
            ->assertSee('TRX-UI-001')
            ->assertSee('Transaksi pengujian UI');
    }

    public function test_empty_purchase_form_starts_with_zero_total(): void
    {
        $this->actingAs($this->user())
            ->get('/purchases/create')
            ->assertOk()
            ->assertSee('Total Pembelian:')
            ->assertSee('Rp 0')
            ->assertDontSee('Rp NaN');
    }
}
