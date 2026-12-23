<?php

namespace Tests\Feature;

use App\Events\PurchaseSubmitted;
use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\AccountType;
use App\Models\GoodsSupplier;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SysUser;
use App\Models\TransactionCategory;
use App\Models\TransactionType;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseTransactionEngineTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): SysUser
    {
        return SysUser::query()->create([
            'username' => 'owner-engine',
            'no_telepon' => '080000000004',
            'email' => 'owner-engine@example.com',
            'password' => 'password',
            'hak_akses' => 'owner',
            'is_active' => true,
        ]);
    }

    private function paymentAccount(SysUser $owner, bool $withPurchaseCategory = true): Account
    {
        $accountType = AccountType::query()->create([
            'account_type_code' => 'CASH',
            'account_type_name' => 'Kas',
            'is_active' => true,
        ]);
        $account = Account::query()->create([
            'account_type_id' => $accountType->account_type_id,
            'account_name' => 'Kas Utama',
            'account_number' => 'CASH-001',
            'user_id' => $owner->user_id,
            'is_active' => true,
        ]);
        AccountBalance::query()->create([
            'account_id' => $account->account_id,
            'current_balance' => 100000,
        ]);

        $type = TransactionType::query()->create([
            'transaction_type_code' => 'OUT',
            'transaction_type_name' => 'Pengeluaran',
            'is_active' => true,
        ]);

        if ($withPurchaseCategory) {
            TransactionCategory::query()->create([
                'transaction_type_id' => $type->transaction_type_id,
                'transaction_categories_code' => 'PURCHASE',
                'transaction_categories_name' => 'Pembelian Barang',
                'is_active' => true,
            ]);
        }

        return $account;
    }

    private function purchase(
        SysUser $owner,
        int|float|string $purchasePrice = 30000,
        int $quantity = 2
    ): Purchase {
        $product = Product::query()->create([
            'product_code' => 'BRG-ENGINE',
            'product_name' => 'Kertas Engine',
            'selling_price' => 50000,
            'product_type' => 'goods',
            'is_active' => true,
        ]);
        $good = $product->goods()->create([
            'stock_quantity' => 10,
            'average_cost' => 4000,
            'minimum_stock' => 5,
            'is_active' => true,
        ]);
        $supplier = Supplier::query()->create([
            'supplier_code' => 'SUP-ENGINE',
            'supplier_name' => 'Supplier Engine',
            'is_active' => true,
        ]);
        $mapping = GoodsSupplier::query()->create([
            'goods_id' => $good->goods_id,
            'supplier_id' => $supplier->supplier_id,
            'conversion_quantity' => 5,
            'purchase_price' => $purchasePrice,
            'minimum_order_quantity' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('purchases.store'), [
                'supplier_id' => $supplier->supplier_id,
                'purchase_date' => '2026-12-16 10:00:00',
                'details' => [[
                    'goods_supplier_id' => $mapping->goods_supplier_id,
                    'quantity' => $quantity,
                    'purchase_price' => $purchasePrice,
                ]],
            ])
            ->assertRedirect();

        return Purchase::query()->with('details')->firstOrFail();
    }

    public function test_submitting_purchase_posts_stock_movements_finance_and_status(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $purchase = $this->purchase($owner);
        $detail = $purchase->details->first();

        $this->post(route('purchases.submit', $purchase), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirectToRoute('purchases.show', $purchase);

        $purchase->refresh();

        $this->assertSame('posted', $purchase->status);
        $this->assertNotNull($purchase->submitted_at);
        $this->assertNotNull($purchase->posted_at);
        $this->assertNotNull($purchase->transaction_id);
        $this->assertSame($account->account_id, $purchase->payment_account_id);

        $this->assertDatabaseHas('goods', [
            'goods_id' => $detail->goods_id,
            'stock_quantity' => 20,
            'average_cost' => 5000,
        ]);
        $this->assertDatabaseHas('product_movements', [
            'goods_id' => $detail->goods_id,
            'source_type' => 'PURCHASE',
            'stock_before' => 10,
            'stock_in' => 10,
            'stock_out' => 0,
            'stock_after' => 20,
        ]);
        $this->assertDatabaseHas('purchase_movements', [
            'purchase_detail_id' => $detail->purchase_detail_id,
        ]);
        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $purchase->transaction_id,
            'account_id' => $account->account_id,
            'balance_before' => 100000,
            'money_in' => 0,
            'money_out' => 60000,
            'balance_after' => 40000,
        ]);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => $account->account_id,
            'current_balance' => 40000,
        ]);
    }

    public function test_purchase_money_is_calculated_in_cents_consistently(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $purchase = $this->purchase($owner, '1.01', 3);

        $this->assertSame('3.03', $purchase->total_amount);
        $this->assertSame('3.03', $purchase->details->first()->subtotal);

        $this->post(route('purchases.submit', $purchase), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirectToRoute('purchases.show', $purchase);

        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $purchase->fresh()->transaction_id,
            'money_out' => 3.03,
            'balance_after' => 99996.97,
        ]);
    }

    public function test_purchase_price_rejects_more_than_two_decimal_places(): void
    {
        $owner = $this->owner();
        $purchase = $this->purchase($owner);
        $detail = $purchase->details->firstOrFail();

        $this->post(route('purchases.store'), [
            'supplier_id' => $purchase->supplier_id,
            'purchase_date' => '2026-12-16 10:00:00',
            'details' => [[
                'goods_supplier_id' => $detail->goods_supplier_id,
                'quantity' => 3,
                'purchase_price' => '1.005',
            ]],
        ])->assertSessionHasErrors('details.0.purchase_price');

        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_finance_failure_rolls_back_submitted_status_and_stock_changes(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner, withPurchaseCategory: false);
        $purchase = $this->purchase($owner);
        $detail = $purchase->details->first();

        $this->post(route('purchases.submit', $purchase), [
            'payment_account_id' => $account->account_id,
        ])->assertSessionHasErrors('finance');

        $this->assertDatabaseHas('purchases', [
            'purchase_id' => $purchase->purchase_id,
            'status' => 'draft',
            'payment_account_id' => null,
            'transaction_id' => null,
        ]);
        $this->assertDatabaseHas('goods', [
            'goods_id' => $detail->goods_id,
            'stock_quantity' => 10,
            'average_cost' => 4000,
        ]);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('purchase_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_details', 0);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => $account->account_id,
            'current_balance' => 100000,
        ]);
    }

    public function test_insufficient_balance_rolls_back_purchase_and_stock_changes(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $purchase = $this->purchase($owner);
        $detail = $purchase->details->first();

        $account->balance()->update(['current_balance' => 50000]);

        $this->post(route('purchases.submit', $purchase), [
            'payment_account_id' => $account->account_id,
        ])->assertSessionHasErrors('details.0.money_out');

        $this->assertDatabaseHas('purchases', [
            'purchase_id' => $purchase->purchase_id,
            'status' => 'draft',
            'payment_account_id' => null,
            'transaction_id' => null,
        ]);
        $this->assertDatabaseHas('goods', [
            'goods_id' => $detail->goods_id,
            'stock_quantity' => 10,
            'average_cost' => 4000,
        ]);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => $account->account_id,
            'current_balance' => 50000,
        ]);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('purchase_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_details', 0);
    }

    public function test_failure_after_stock_movements_rolls_back_every_table(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $purchase = $this->purchase($owner);
        $detail = $purchase->details->first();

        AccountBalance::query()
            ->where('account_id', $account->account_id)
            ->delete();

        $this->post(route('purchases.submit', $purchase), [
            'payment_account_id' => $account->account_id,
        ])->assertSessionHasErrors('details.0.account_id');

        $this->assertDatabaseHas('purchases', [
            'purchase_id' => $purchase->purchase_id,
            'status' => 'draft',
            'payment_account_id' => null,
            'transaction_id' => null,
        ]);
        $this->assertDatabaseHas('goods', [
            'goods_id' => $detail->goods_id,
            'stock_quantity' => 10,
            'average_cost' => 4000,
        ]);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('purchase_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_details', 0);
    }

    public function test_failure_on_second_item_rolls_back_first_item_movement(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $purchase = $this->purchase($owner);
        $firstDetail = $purchase->details->first();

        $secondProduct = Product::query()->create([
            'product_code' => 'BRG-ENGINE-2',
            'product_name' => 'Tinta Engine',
            'selling_price' => 25000,
            'product_type' => 'goods',
            'is_active' => true,
        ]);
        $secondGood = $secondProduct->goods()->create([
            'stock_quantity' => 5,
            'average_cost' => 8000,
            'minimum_stock' => 2,
            'is_active' => true,
        ]);
        $secondDetail = $purchase->details()->create([
            'goods_id' => $secondGood->goods_id,
            'quantity' => 1,
            'conversion_quantity' => 1,
            'purchase_price' => 10000,
            'subtotal' => 10000,
        ]);
        $purchase->update(['total_amount' => 70000]);
        $secondProduct->update(['is_active' => false]);

        $this->post(route('purchases.submit', $purchase), [
            'payment_account_id' => $account->account_id,
        ])->assertSessionHasErrors('details.1.goods_id');

        $this->assertDatabaseHas('purchases', [
            'purchase_id' => $purchase->purchase_id,
            'status' => 'draft',
            'payment_account_id' => null,
            'transaction_id' => null,
        ]);
        $this->assertDatabaseHas('goods', [
            'goods_id' => $firstDetail->goods_id,
            'stock_quantity' => 10,
            'average_cost' => 4000,
        ]);
        $this->assertDatabaseHas('goods', [
            'goods_id' => $secondDetail->goods_id,
            'stock_quantity' => 5,
            'average_cost' => 8000,
        ]);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('purchase_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_details', 0);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => $account->account_id,
            'current_balance' => 100000,
        ]);
    }

    public function test_posted_purchase_cannot_be_posted_twice(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $purchase = $this->purchase($owner);

        $this->post(route('purchases.submit', $purchase), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirect();

        $purchase->refresh();
        $firstTransactionId = $purchase->transaction_id;
        $firstPostedAt = $purchase->posted_at;

        $this->post(route('purchases.submit', $purchase), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirectToRoute('purchases.show', $purchase)
            ->assertSessionDoesntHaveErrors();

        $purchase->refresh();

        $this->assertSame($firstTransactionId, $purchase->transaction_id);
        $this->assertTrue($firstPostedAt->equalTo($purchase->posted_at));
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('transaction_details', 1);
        $this->assertDatabaseCount('product_movements', 1);
        $this->assertDatabaseCount('purchase_movements', 1);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => $account->account_id,
            'current_balance' => 40000,
        ]);
    }

    public function test_redelivered_submitted_event_returns_existing_posting(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $purchase = $this->purchase($owner);
        $stalePurchaseEventPayload = $purchase->replicate();
        $stalePurchaseEventPayload->purchase_id = $purchase->purchase_id;

        $this->post(route('purchases.submit', $purchase), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirect();

        $purchase->refresh();
        $firstTransactionId = $purchase->transaction_id;

        PurchaseSubmitted::dispatch($stalePurchaseEventPayload);

        $purchase->refresh();

        $this->assertSame($firstTransactionId, $purchase->transaction_id);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('transaction_details', 1);
        $this->assertDatabaseCount('product_movements', 1);
        $this->assertDatabaseCount('purchase_movements', 1);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => $account->account_id,
            'current_balance' => 40000,
        ]);
    }

    public function test_default_finance_seed_is_idempotent_and_preserves_existing_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = SysUser::query()->where('username', 'owner')->firstOrFail();
        $originalPassword = $owner->password;
        $cashType = AccountType::query()->where('account_type_code', 'CASH')->firstOrFail();
        $cashType->update(['is_active' => false]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($originalPassword, $owner->fresh()->password);
        $this->assertFalse($cashType->fresh()->is_active);
        $this->assertDatabaseCount('sys_user', 1);
        $this->assertDatabaseCount('account_type', 1);
        $this->assertDatabaseCount('account', 1);
        $this->assertDatabaseCount('account_balance', 1);
        $this->assertDatabaseCount('transaction_type', 2);
        $this->assertDatabaseCount('transaction_categories', 4);
        $this->assertDatabaseHas('transaction_categories', [
            'transaction_type_id' => TransactionType::query()
                ->where('transaction_type_code', 'IN')
                ->value('transaction_type_id'),
            'transaction_categories_code' => 'SALE',
            'transaction_categories_name' => 'Penjualan',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('transaction_categories', [
            'transaction_categories_code' => 'REVERSAL_IN',
            'is_system' => true,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('transaction_categories', [
            'transaction_categories_code' => 'REVERSAL_OUT',
            'is_system' => true,
            'is_active' => true,
        ]);
    }
}
