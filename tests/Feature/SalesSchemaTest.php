<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Product;
use App\Models\ProductMovement;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SaleGood;
use App\Models\SaleMovement;
use App\Models\SysUser;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\TransactionDetail;
use App\Models\TransactionType;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SalesSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_draft_does_not_require_finance_transaction_or_payment_account(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = SysUser::query()->where('username', 'owner')->firstOrFail();
        $sale = Sale::query()->create([
            'user_id' => $owner->user_id,
            'sales_number' => 'SALE-SCHEMA-001',
            'sales_date' => '2026-12-23 17:00:00',
            'status' => Sale::STATUS_DRAFT,
            'total_amount' => '0.00',
        ]);

        $this->assertNull($sale->transaction_id);
        $this->assertNull($sale->payment_account_id);
        $this->assertSame(Sale::STATUS_DRAFT, $sale->status);
        $this->assertSame('0.00', $sale->total_amount);
        $this->assertNull($sale->submitted_at);
        $this->assertNull($sale->posted_at);
    }

    public function test_sale_payment_account_relation_is_available_for_posting(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = SysUser::query()->where('username', 'owner')->firstOrFail();
        $account = Account::query()->where('account_name', 'Kas Utama')->firstOrFail();
        $sale = Sale::query()->create([
            'payment_account_id' => $account->account_id,
            'user_id' => $owner->user_id,
            'sales_number' => 'SALE-SCHEMA-002',
            'sales_date' => '2026-12-23 17:00:00',
            'status' => Sale::STATUS_SUBMITTED,
            'total_amount' => '10000.00',
            'submitted_at' => now(),
        ]);

        $this->assertTrue($sale->paymentAccount->is($account));
        $this->assertTrue($account->salesPayments->contains($sale));
    }

    public function test_one_sale_detail_cannot_create_multiple_sale_movements(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = SysUser::query()->where('username', 'owner')->firstOrFail();
        $product = Product::query()->create([
            'product_code' => 'SALE-SCHEMA-GOOD',
            'product_name' => 'Barang Schema Sales',
            'selling_price' => '10000.00',
            'product_type' => 'goods',
            'is_active' => true,
        ]);
        $good = $product->goods()->create([
            'stock_quantity' => 10,
            'average_cost' => '5000.00',
            'minimum_stock' => 1,
            'is_active' => true,
        ]);
        $sale = Sale::query()->create([
            'user_id' => $owner->user_id,
            'sales_number' => 'SALE-SCHEMA-003',
            'sales_date' => '2026-12-23 17:00:00',
            'status' => Sale::STATUS_DRAFT,
            'total_amount' => '10000.00',
        ]);
        $detail = SaleDetail::query()->create([
            'sales_id' => $sale->sales_id,
            'quantity' => 1,
            'unit_price' => '10000.00',
            'discount_amount' => '0.00',
            'subtotal' => '10000.00',
        ]);
        SaleGood::query()->create([
            'sales_detail_id' => $detail->sales_detail_id,
            'goods_id' => $good->goods_id,
            'unit_cost' => null,
        ]);

        $firstMovement = ProductMovement::query()->create([
            'goods_id' => $good->goods_id,
            'source_type' => 'SALE',
            'stock_before' => 10,
            'stock_in' => 0,
            'stock_out' => 1,
            'stock_after' => 9,
        ]);
        SaleMovement::query()->create([
            'product_movement_id' => $firstMovement->product_movement_id,
            'sales_detail_id' => $detail->sales_detail_id,
        ]);

        $secondMovement = ProductMovement::query()->create([
            'goods_id' => $good->goods_id,
            'source_type' => 'SALE',
            'stock_before' => 9,
            'stock_in' => 0,
            'stock_out' => 1,
            'stock_after' => 8,
        ]);

        $this->expectException(QueryException::class);

        SaleMovement::query()->create([
            'product_movement_id' => $secondMovement->product_movement_id,
            'sales_detail_id' => $detail->sales_detail_id,
        ]);
    }

    public function test_sales_domain_relations_can_be_eager_loaded_without_orphans(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = SysUser::query()->where('username', 'owner')->firstOrFail();
        $account = Account::query()->where('account_name', 'Kas Utama')->firstOrFail();
        $incomeType = TransactionType::query()
            ->where('transaction_type_code', 'IN')
            ->firstOrFail();
        $saleCategory = TransactionCategory::query()
            ->where('transaction_categories_code', 'SALE')
            ->firstOrFail();

        $goodsProduct = Product::query()->create([
            'product_code' => 'SALE-REL-GOOD',
            'product_name' => 'Barang Relation Sales',
            'selling_price' => '10000.00',
            'product_type' => 'goods',
            'is_active' => true,
        ]);
        $good = $goodsProduct->goods()->create([
            'stock_quantity' => 10,
            'average_cost' => '5000.00',
            'minimum_stock' => 1,
            'is_active' => true,
        ]);

        $serviceProduct = Product::query()->create([
            'product_code' => 'SALE-REL-SERVICE',
            'product_name' => 'Jasa Relation Sales',
            'selling_price' => '2000.00',
            'product_type' => 'service',
            'is_active' => true,
        ]);
        $service = $serviceProduct->service()->create([
            'unit_name' => 'lembar',
            'is_active' => true,
        ]);
        $variant = $service->serviceVariants()->create([
            'variant_name' => 'Hitam Putih',
            'selling_price' => '2000.00',
            'is_active' => true,
        ]);

        $transaction = Transaction::query()->create([
            'transaction_number' => 'TRX-SALE-REL-001',
            'transaction_type_id' => $incomeType->transaction_type_id,
            'transaction_categories_id' => $saleCategory->transaction_categories_id,
            'transaction_date' => '2026-12-23 17:30:00',
            'description' => 'Fixture relation sales',
        ]);
        TransactionDetail::query()->create([
            'transaction_id' => $transaction->transaction_id,
            'account_id' => $account->account_id,
            'balance_before' => '10000000.00',
            'money_in' => '14000.00',
            'money_out' => '0.00',
            'balance_after' => '10014000.00',
        ]);

        $sale = Sale::query()->create([
            'transaction_id' => $transaction->transaction_id,
            'payment_account_id' => $account->account_id,
            'user_id' => $owner->user_id,
            'sales_number' => 'SALE-REL-001',
            'sales_date' => '2026-12-23 17:30:00',
            'status' => Sale::STATUS_POSTED,
            'total_amount' => '14000.00',
            'submitted_at' => '2026-12-23 17:30:00',
            'posted_at' => '2026-12-23 17:30:01',
        ]);

        $goodsDetail = $sale->details()->create([
            'quantity' => 1,
            'unit_price' => '10000.00',
            'discount_amount' => '0.00',
            'subtotal' => '10000.00',
        ]);
        $goodsDetail->saleGood()->create([
            'goods_id' => $good->goods_id,
            'unit_cost' => '5000.00',
        ]);
        $movement = ProductMovement::query()->create([
            'goods_id' => $good->goods_id,
            'source_type' => 'SALE',
            'stock_before' => 10,
            'stock_in' => 0,
            'stock_out' => 1,
            'stock_after' => 9,
        ]);
        $goodsDetail->saleMovement()->create([
            'product_movement_id' => $movement->product_movement_id,
        ]);

        $serviceDetail = $sale->details()->create([
            'quantity' => 2,
            'unit_price' => '2000.00',
            'discount_amount' => '0.00',
            'subtotal' => '4000.00',
        ]);
        $serviceDetail->saleService()->create([
            'service_variant_id' => $variant->service_variant_id,
        ]);

        $loadedSale = Sale::query()->with([
            'user',
            'transaction.details.account',
            'paymentAccount.balance',
            'details.saleGood.good.product',
            'details.saleService.serviceVariant.service.product',
            'details.saleMovement.productMovement',
        ])->findOrFail($sale->sales_id);

        $this->assertTrue($loadedSale->user->is($owner));
        $this->assertTrue($loadedSale->transaction->is($transaction));
        $this->assertTrue($loadedSale->paymentAccount->is($account));
        $this->assertCount(2, $loadedSale->details);

        $loadedGoodsDetail = $loadedSale->details
            ->first(fn (SaleDetail $detail) => $detail->saleGood !== null);
        $loadedServiceDetail = $loadedSale->details
            ->first(fn (SaleDetail $detail) => $detail->saleService !== null);

        $this->assertSame(
            'SALE-REL-GOOD',
            $loadedGoodsDetail->saleGood->good->product->product_code
        );
        $this->assertTrue($loadedGoodsDetail->saleMovement->productMovement->is($movement));
        $this->assertSame(
            'SALE-REL-SERVICE',
            $loadedServiceDetail->saleService->serviceVariant->service->product->product_code
        );
        $this->assertNull($loadedServiceDetail->saleMovement);

        $this->assertSame(0, $this->orphanCount('sales_detail', 'sales', 'sales_id'));
        $this->assertSame(0, $this->orphanCount('sales_goods', 'sales_detail', 'sales_detail_id'));
        $this->assertSame(0, $this->orphanCount('sales_services', 'sales_detail', 'sales_detail_id'));
        $this->assertSame(0, $this->orphanCount('sale_movements', 'sales_detail', 'sales_detail_id'));
        $this->assertSame(0, $this->orphanCount(
            'sale_movements',
            'product_movements',
            'product_movement_id'
        ));
    }

    private function orphanCount(
        string $childTable,
        string $parentTable,
        string $foreignKey
    ): int {
        return DB::table("$childTable as child")
            ->leftJoin(
                "$parentTable as parent",
                "parent.$foreignKey",
                '=',
                "child.$foreignKey"
            )
            ->whereNull("parent.$foreignKey")
            ->count();
    }
}
