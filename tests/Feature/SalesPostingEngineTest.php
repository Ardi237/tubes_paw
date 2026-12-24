<?php

namespace Tests\Feature;

use App\Events\SaleSubmitted;
use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\AccountType;
use App\Models\Good;
use App\Models\Product;
use App\Models\Sale;
use App\Models\ServiceVariant;
use App\Models\SysUser;
use App\Models\TransactionCategory;
use App\Models\TransactionType;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesPostingEngineTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): SysUser
    {
        return SysUser::query()->create([
            'username' => 'owner-sales-engine',
            'no_telepon' => '080000000092',
            'email' => 'owner-sales-engine@example.com',
            'password' => 'password',
            'hak_akses' => 'owner',
            'is_active' => true,
        ]);
    }

    private function paymentAccount(SysUser $owner, bool $withBalance = true): Account
    {
        $accountType = AccountType::query()->create([
            'account_type_code' => 'CASH',
            'account_type_name' => 'Kas',
            'is_active' => true,
        ]);
        $account = Account::query()->create([
            'account_type_id' => $accountType->account_type_id,
            'account_name' => 'Kas Penjualan',
            'account_number' => 'SALE-CASH-001',
            'user_id' => $owner->user_id,
            'is_active' => true,
        ]);

        if ($withBalance) {
            AccountBalance::query()->create([
                'account_id' => $account->account_id,
                'current_balance' => '1000.00',
            ]);
        }

        $type = TransactionType::query()->create([
            'transaction_type_code' => 'IN',
            'transaction_type_name' => 'Pemasukan',
            'is_active' => true,
        ]);
        TransactionCategory::query()->create([
            'transaction_type_id' => $type->transaction_type_id,
            'transaction_categories_code' => 'SALE',
            'transaction_categories_name' => 'Penjualan',
            'is_active' => true,
        ]);

        return $account;
    }

    private function good(
        string $code = 'SALE-ENGINE-GOOD',
        string $price = '1000.10',
        int $stock = 10
    ): Good {
        $product = Product::query()->create([
            'product_code' => $code,
            'product_name' => 'Barang '.$code,
            'selling_price' => $price,
            'product_type' => 'goods',
            'is_active' => true,
        ]);

        return $product->goods()->create([
            'stock_quantity' => $stock,
            'average_cost' => '400.00',
            'minimum_stock' => 2,
            'is_active' => true,
        ]);
    }

    private function serviceVariant(): ServiceVariant
    {
        $product = Product::query()->create([
            'product_code' => 'SALE-ENGINE-SERVICE',
            'product_name' => 'Jasa Engine',
            'selling_price' => '500.25',
            'product_type' => 'service',
            'is_active' => true,
        ]);
        $service = $product->service()->create([
            'unit_name' => 'lembar',
            'is_active' => true,
        ]);

        return $service->serviceVariants()->create([
            'variant_name' => 'Warna',
            'selling_price' => '500.25',
            'is_active' => true,
        ]);
    }

    private function draft(SysUser $owner, array $details): Sale
    {
        return app(SaleService::class)->createDraft([
            'sales_date' => '2026-12-24 15:00:00',
            'description' => 'Penjualan engine',
            'details' => $details,
        ], $owner->user_id);
    }

    public function test_posting_mixed_sale_updates_stock_movements_finance_and_status(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $good = $this->good();
        $variant = $this->serviceVariant();
        $sale = $this->draft($owner, [
            [
                'item_type' => 'goods',
                'item_id' => $good->goods_id,
                'quantity' => 2,
                'discount_amount' => '0.10',
            ],
            [
                'item_type' => 'service',
                'item_id' => $variant->service_variant_id,
                'quantity' => 3,
                'discount_amount' => '0.05',
            ],
        ]);
        $goodsDetail = $sale->details->first(fn ($detail) => $detail->saleGood !== null);

        $this->actingAs($owner)
            ->post(route('sales.submit', $sale), [
                'payment_account_id' => $account->account_id,
            ])
            ->assertRedirectToRoute('sales.show', $sale)
            ->assertSessionDoesntHaveErrors();

        $sale->refresh();

        $this->assertSame(Sale::STATUS_POSTED, $sale->status);
        $this->assertNotNull($sale->submitted_at);
        $this->assertNotNull($sale->posted_at);
        $this->assertNotNull($sale->transaction_id);
        $this->assertSame($account->account_id, $sale->payment_account_id);
        $this->assertDatabaseHas('goods', [
            'goods_id' => $good->goods_id,
            'stock_quantity' => 8,
            'average_cost' => 400,
        ]);
        $this->assertDatabaseHas('product_movements', [
            'goods_id' => $good->goods_id,
            'source_type' => 'SALE',
            'stock_before' => 10,
            'stock_in' => 0,
            'stock_out' => 2,
            'stock_after' => 8,
        ]);
        $this->assertDatabaseHas('sale_movements', [
            'sales_detail_id' => $goodsDetail->sales_detail_id,
        ]);
        $this->assertDatabaseHas('sales_goods', [
            'sales_detail_id' => $goodsDetail->sales_detail_id,
            'unit_cost' => 400,
        ]);
        $this->assertDatabaseCount('product_movements', 1);
        $this->assertDatabaseCount('sale_movements', 1);
        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $sale->transaction_id,
            'account_id' => $account->account_id,
            'balance_before' => 1000,
            'money_in' => 3500.80,
            'money_out' => 0,
            'balance_after' => 4500.80,
        ]);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => $account->account_id,
            'current_balance' => 4500.80,
        ]);
    }

    public function test_karyawan_can_post_sale_and_view_invoice_without_owner_access(): void
    {
        $owner = $this->owner();
        $employee = SysUser::query()->create([
            'username' => 'karyawan-sales-engine',
            'no_telepon' => '080000000093',
            'email' => 'karyawan-sales-engine@example.com',
            'password' => 'password',
            'hak_akses' => 'karywan',
            'is_active' => true,
        ]);
        $account = $this->paymentAccount($owner);
        $good = $this->good(stock: 3);
        $sale = $this->draft($employee, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 1,
        ]]);

        $this->actingAs($employee)
            ->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('Ajukan dan Posting')
            ->assertDontSee('href="'.route('finance.index').'"', false);

        $this->post(route('sales.submit', $sale), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirectToRoute('sales.show', $sale);

        $sale->refresh();
        $this->assertSame(Sale::STATUS_POSTED, $sale->status);
        $this->assertSame(2, $good->fresh()->stock_quantity);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => $account->account_id,
            'current_balance' => 2000.10,
        ]);

        $this->get(route('sales.invoice', $sale))->assertOk();
        $this->get(route('finance.index'))->assertForbidden();
        $this->get(route('purchases.index'))->assertForbidden();
        $this->get(route('products.index'))->assertForbidden();
    }

    public function test_goods_only_sale_posts_stock_and_provides_invoice(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $good = $this->good();
        $sale = $this->draft($owner, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 2,
        ]]);

        $this->actingAs($owner)->post(route('sales.submit', $sale), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirectToRoute('sales.show', $sale);

        $this->assertSame(Sale::STATUS_POSTED, $sale->fresh()->status);
        $this->assertSame(8, $good->fresh()->stock_quantity);
        $this->assertDatabaseCount('product_movements', 1);
        $this->assertDatabaseCount('sale_movements', 1);

        $this->get(route('sales.invoice', $sale))
            ->assertOk()
            ->assertSee('Invoice Penjualan')
            ->assertSee('LUNAS')
            ->assertSee('Cetak Invoice')
            ->assertSee($sale->sales_number);
    }

    public function test_service_only_sale_posts_finance_without_changing_stock(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $unrelatedGood = $this->good();
        $variant = $this->serviceVariant();
        $sale = $this->draft($owner, [[
            'item_type' => 'service',
            'item_id' => $variant->service_variant_id,
            'quantity' => 2,
        ]]);

        $this->actingAs($owner)->post(route('sales.submit', $sale), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirectToRoute('sales.show', $sale);

        $this->assertSame(Sale::STATUS_POSTED, $sale->fresh()->status);
        $this->assertSame(10, $unrelatedGood->fresh()->stock_quantity);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('sale_movements', 0);
        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $sale->fresh()->transaction_id,
            'money_in' => 1000.50,
            'money_out' => 0,
        ]);
        $this->assertSame('2000.50', $account->balance->fresh()->current_balance);
    }

    public function test_insufficient_stock_rolls_back_submission_and_every_posting_table(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $good = $this->good(stock: 1);
        $sale = $this->draft($owner, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 2,
        ]]);

        $this->actingAs($owner)
            ->post(route('sales.submit', $sale), [
                'payment_account_id' => $account->account_id,
            ])
            ->assertSessionHasErrors('details.0.quantity');

        $this->assertDatabaseHas('sales', [
            'sales_id' => $sale->sales_id,
            'status' => Sale::STATUS_DRAFT,
            'payment_account_id' => null,
            'transaction_id' => null,
            'submitted_at' => null,
        ]);
        $this->assertSame(1, $good->fresh()->stock_quantity);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('sale_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_details', 0);
        $this->assertSame('1000.00', $account->balance->fresh()->current_balance);
    }

    public function test_finance_failure_after_stock_movement_rolls_back_everything(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner, withBalance: false);
        $good = $this->good();
        $sale = $this->draft($owner, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 2,
        ]]);

        $this->actingAs($owner)
            ->post(route('sales.submit', $sale), [
                'payment_account_id' => $account->account_id,
            ])
            ->assertSessionHasErrors('details.0.account_id');

        $this->assertSame(Sale::STATUS_DRAFT, $sale->fresh()->status);
        $this->assertNull($sale->fresh()->payment_account_id);
        $this->assertSame(10, $good->fresh()->stock_quantity);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('sale_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_details', 0);
    }

    public function test_tampered_detail_total_aborts_posting_without_side_effects(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $good = $this->good();
        $sale = $this->draft($owner, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 1,
        ]]);
        $sale->details()->firstOrFail()->update(['subtotal' => '1.00']);

        $this->actingAs($owner)
            ->post(route('sales.submit', $sale), [
                'payment_account_id' => $account->account_id,
            ])
            ->assertSessionHasErrors('details.0.subtotal');

        $this->assertSame(Sale::STATUS_DRAFT, $sale->fresh()->status);
        $this->assertSame(10, $good->fresh()->stock_quantity);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('1000.00', $account->balance->fresh()->current_balance);
    }

    public function test_second_item_failure_rolls_back_first_item_movement(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $firstGood = $this->good('SALE-FIRST', stock: 5);
        $secondGood = $this->good('SALE-SECOND', stock: 0);
        $sale = $this->draft($owner, [
            [
                'item_type' => 'goods',
                'item_id' => $firstGood->goods_id,
                'quantity' => 1,
            ],
            [
                'item_type' => 'goods',
                'item_id' => $secondGood->goods_id,
                'quantity' => 1,
            ],
        ]);

        $this->actingAs($owner)->post(route('sales.submit', $sale), [
            'payment_account_id' => $account->account_id,
        ])->assertSessionHasErrors('details.1.quantity');

        $this->assertSame(Sale::STATUS_DRAFT, $sale->fresh()->status);
        $this->assertSame(5, $firstGood->fresh()->stock_quantity);
        $this->assertSame(0, $secondGood->fresh()->stock_quantity);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('sale_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('1000.00', $account->balance->fresh()->current_balance);
    }

    public function test_inactive_product_is_rejected_during_posting(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $good = $this->good();
        $sale = $this->draft($owner, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 1,
        ]]);
        $good->product->update(['is_active' => false]);

        $this->actingAs($owner)->post(route('sales.submit', $sale), [
            'payment_account_id' => $account->account_id,
        ])->assertSessionHasErrors('details.0.item_id');

        $this->assertSame(Sale::STATUS_DRAFT, $sale->fresh()->status);
        $this->assertSame(10, $good->fresh()->stock_quantity);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_inactive_payment_account_is_rejected_before_submission(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $good = $this->good();
        $sale = $this->draft($owner, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 1,
        ]]);
        $account->update(['is_active' => false]);

        $this->actingAs($owner)->post(route('sales.submit', $sale), [
            'payment_account_id' => $account->account_id,
        ])->assertSessionHasErrors('payment_account_id');

        $this->assertSame(Sale::STATUS_DRAFT, $sale->fresh()->status);
        $this->assertNull($sale->fresh()->submitted_at);
        $this->assertSame(10, $good->fresh()->stock_quantity);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_posted_sale_cannot_be_posted_twice(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $good = $this->good();
        $sale = $this->draft($owner, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 2,
        ]]);

        $this->actingAs($owner)->post(route('sales.submit', $sale), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirect();

        $sale->refresh();
        $firstTransactionId = $sale->transaction_id;
        $firstPostedAt = $sale->posted_at;

        $this->post(route('sales.submit', $sale), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirectToRoute('sales.show', $sale)
            ->assertSessionDoesntHaveErrors();

        $sale->refresh();

        $this->assertSame($firstTransactionId, $sale->transaction_id);
        $this->assertTrue($firstPostedAt->equalTo($sale->posted_at));
        $this->assertSame(8, $good->fresh()->stock_quantity);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('transaction_details', 1);
        $this->assertDatabaseCount('product_movements', 1);
        $this->assertDatabaseCount('sale_movements', 1);
        $this->assertSame('3000.20', $account->balance->fresh()->current_balance);
    }

    public function test_redelivered_submitted_event_returns_existing_posting(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $good = $this->good();
        $sale = $this->draft($owner, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 1,
        ]]);
        $stalePayload = $sale->replicate();
        $stalePayload->sales_id = $sale->sales_id;

        $this->actingAs($owner)->post(route('sales.submit', $sale), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirect();

        $transactionId = $sale->fresh()->transaction_id;
        SaleSubmitted::dispatch($stalePayload);

        $this->assertSame($transactionId, $sale->fresh()->transaction_id);
        $this->assertSame(9, $good->fresh()->stock_quantity);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('product_movements', 1);
        $this->assertDatabaseCount('sale_movements', 1);
        $this->assertSame('2000.10', $account->balance->fresh()->current_balance);
    }

    public function test_reports_only_count_posted_sales(): void
    {
        $owner = $this->owner();
        $account = $this->paymentAccount($owner);
        $good = $this->good();
        $postedSale = $this->draft($owner, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 1,
        ]]);

        $this->actingAs($owner)->post(route('sales.submit', $postedSale), [
            'payment_account_id' => $account->account_id,
        ])->assertRedirect();

        $draftSale = $this->draft($owner, [[
            'item_type' => 'goods',
            'item_id' => $good->goods_id,
            'quantity' => 2,
        ]]);
        $dateFilter = [
            'start_date' => '2026-12-24',
            'end_date' => '2026-12-24',
        ];

        $this->get(route('inventory.sales-report', $dateFilter))
            ->assertOk()
            ->assertSee($postedSale->sales_number)
            ->assertDontSee($draftSale->sales_number);

        $this->get(route('inventory.dashboard', $dateFilter))
            ->assertOk()
            ->assertViewHas(
                'sales',
                fn ($sales) => (float) $sales->total_sales === 1000.10
            );
    }
}
