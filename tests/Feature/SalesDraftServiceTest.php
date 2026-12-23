<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\ServiceVariant;
use App\Models\SysUser;
use App\Services\SaleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SalesDraftServiceTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): SysUser
    {
        $this->seed(DatabaseSeeder::class);

        return SysUser::query()->where('username', 'owner')->firstOrFail();
    }

    private function good(
        string $code = 'DRAFT-GOOD',
        string $price = '1000.10'
    ) {
        $product = Product::query()->create([
            'product_code' => $code,
            'product_name' => 'Barang '.$code,
            'selling_price' => $price,
            'product_type' => 'goods',
            'is_active' => true,
        ]);

        return $product->goods()->create([
            'stock_quantity' => 20,
            'average_cost' => '500.00',
            'minimum_stock' => 2,
            'is_active' => true,
        ]);
    }

    private function serviceVariant(
        string $code = 'DRAFT-SERVICE',
        string $price = '500.25'
    ): ServiceVariant {
        $product = Product::query()->create([
            'product_code' => $code,
            'product_name' => 'Jasa '.$code,
            'selling_price' => $price,
            'product_type' => 'service',
            'is_active' => true,
        ]);
        $service = $product->service()->create([
            'unit_name' => 'lembar',
            'is_active' => true,
        ]);

        return $service->serviceVariants()->create([
            'variant_name' => 'Varian '.$code,
            'selling_price' => $price,
            'is_active' => true,
        ]);
    }

    public function test_mixed_draft_uses_server_prices_and_does_not_touch_stock_or_finance(): void
    {
        $owner = $this->owner();
        $good = $this->good();
        $variant = $this->serviceVariant();

        $sale = app(SaleService::class)->createDraft([
            'sales_date' => '2026-12-23 18:00:00',
            'description' => 'Draft campuran',
            'details' => [
                [
                    'item_type' => 'goods',
                    'item_id' => $good->goods_id,
                    'quantity' => 2,
                    'discount_amount' => '0.10',
                    'unit_price' => '1.00',
                ],
                [
                    'item_type' => 'service',
                    'item_id' => $variant->service_variant_id,
                    'quantity' => 3,
                    'discount_amount' => '0.05',
                    'unit_price' => '1.00',
                ],
            ],
        ], $owner->user_id);

        $this->assertStringStartsWith('SAL-', $sale->sales_number);
        $this->assertSame(Sale::STATUS_DRAFT, $sale->status);
        $this->assertSame('3500.80', $sale->total_amount);
        $this->assertNull($sale->transaction_id);
        $this->assertNull($sale->payment_account_id);
        $this->assertCount(2, $sale->details);

        $goodsDetail = $sale->details->first(fn ($detail) => $detail->saleGood !== null);
        $serviceDetail = $sale->details->first(fn ($detail) => $detail->saleService !== null);

        $this->assertSame('1000.10', $goodsDetail->unit_price);
        $this->assertSame('2000.10', $goodsDetail->subtotal);
        $this->assertNull($goodsDetail->saleGood->unit_cost);
        $this->assertSame('500.25', $serviceDetail->unit_price);
        $this->assertSame('1500.70', $serviceDetail->subtotal);
        $this->assertSame(20, $good->fresh()->stock_quantity);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('sale_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseHas('account_balance', [
            'account_id' => 1,
            'current_balance' => 10000000,
        ]);
    }

    public function test_invalid_second_item_rolls_back_the_entire_draft(): void
    {
        $owner = $this->owner();
        $good = $this->good();
        $variant = $this->serviceVariant();
        $variant->update(['is_active' => false]);

        try {
            app(SaleService::class)->createDraft([
                'sales_date' => '2026-12-23 18:00:00',
                'details' => [
                    [
                        'item_type' => 'goods',
                        'item_id' => $good->goods_id,
                        'quantity' => 1,
                    ],
                    [
                        'item_type' => 'service',
                        'item_id' => $variant->service_variant_id,
                        'quantity' => 1,
                    ],
                ],
            ], $owner->user_id);
            $this->fail('ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('details.1.item_id', $exception->errors());
        }

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sales_detail', 0);
        $this->assertDatabaseCount('sales_goods', 0);
        $this->assertDatabaseCount('sales_services', 0);
    }

    public function test_duplicate_items_and_excessive_discount_are_rejected(): void
    {
        $owner = $this->owner();
        $good = $this->good();
        $service = app(SaleService::class);

        try {
            $service->createDraft([
                'sales_date' => '2026-12-23 18:00:00',
                'details' => [
                    ['item_type' => 'goods', 'item_id' => $good->goods_id, 'quantity' => 1],
                    ['item_type' => 'goods', 'item_id' => $good->goods_id, 'quantity' => 1],
                ],
            ], $owner->user_id);
            $this->fail('Duplicate item validation was not triggered.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('details.1.item_id', $exception->errors());
        }

        try {
            $service->createDraft([
                'sales_date' => '2026-12-23 18:00:00',
                'details' => [[
                    'item_type' => 'goods',
                    'item_id' => $good->goods_id,
                    'quantity' => 1,
                    'discount_amount' => '1000.11',
                ]],
            ], $owner->user_id);
            $this->fail('Excessive discount validation was not triggered.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('details.0.discount_amount', $exception->errors());
        }

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_draft_can_be_replaced_atomically_with_another_item_type(): void
    {
        $owner = $this->owner();
        $good = $this->good();
        $variant = $this->serviceVariant();
        $service = app(SaleService::class);

        $sale = $service->createDraft([
            'sales_date' => '2026-12-23 18:00:00',
            'details' => [[
                'item_type' => 'goods',
                'item_id' => $good->goods_id,
                'quantity' => 2,
            ]],
        ], $owner->user_id);

        $updatedSale = $service->updateDraft($sale, [
            'sales_date' => '2026-12-23 19:00:00',
            'description' => 'Diganti menjadi jasa',
            'details' => [[
                'item_type' => 'service',
                'item_id' => $variant->service_variant_id,
                'quantity' => 2,
            ]],
        ]);

        $this->assertSame('Diganti menjadi jasa', $updatedSale->description);
        $this->assertSame('1000.50', $updatedSale->total_amount);
        $this->assertCount(1, $updatedSale->details);
        $this->assertNull($updatedSale->details->first()->saleGood);
        $this->assertNotNull($updatedSale->details->first()->saleService);
        $this->assertDatabaseCount('sales_goods', 0);
        $this->assertDatabaseCount('sales_services', 1);
    }

    public function test_non_draft_sale_cannot_be_updated_or_cancelled(): void
    {
        $owner = $this->owner();
        $good = $this->good();
        $service = app(SaleService::class);
        $sale = $service->createDraft([
            'sales_date' => '2026-12-23 18:00:00',
            'details' => [[
                'item_type' => 'goods',
                'item_id' => $good->goods_id,
                'quantity' => 1,
            ]],
        ], $owner->user_id);
        $sale->update(['status' => Sale::STATUS_POSTED]);

        try {
            $service->updateDraft($sale, [
                'sales_date' => '2026-12-23 19:00:00',
                'details' => [[
                    'item_type' => 'goods',
                    'item_id' => $good->goods_id,
                    'quantity' => 2,
                ]],
            ]);
            $this->fail('Posted sale was updated.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        try {
            $service->cancelDraft($sale);
            $this->fail('Posted sale was cancelled.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(Sale::STATUS_POSTED, $sale->fresh()->status);
    }

    public function test_draft_can_be_cancelled_without_removing_its_details(): void
    {
        $owner = $this->owner();
        $good = $this->good();
        $service = app(SaleService::class);
        $sale = $service->createDraft([
            'sales_date' => '2026-12-23 18:00:00',
            'details' => [[
                'item_type' => 'goods',
                'item_id' => $good->goods_id,
                'quantity' => 1,
            ]],
        ], $owner->user_id);

        $cancelledSale = $service->cancelDraft($sale);

        $this->assertSame(Sale::STATUS_CANCELLED, $cancelledSale->status);
        $this->assertCount(1, $cancelledSale->details);
        $this->assertDatabaseCount('sales_detail', 1);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('transactions', 0);
    }
}
