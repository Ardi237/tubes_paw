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
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
