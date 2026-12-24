<?php

namespace Tests\Feature;

use App\Models\GoodsSupplier;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SysUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchasePriceHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function goods(string $code, bool $active = true): Product
    {
        $product = Product::query()->create([
            'product_code' => $code,
            'product_name' => 'Barang '.$code,
            'selling_price' => '1000.00',
            'product_type' => 'goods',
            'is_active' => $active,
        ]);
        $product->goods()->create([
            'stock_quantity' => 0,
            'average_cost' => '0.00',
            'minimum_stock' => 0,
            'is_active' => $active,
        ]);

        return $product->load('goods');
    }

    private function supplier(string $code): Supplier
    {
        return Supplier::query()->create([
            'supplier_code' => $code,
            'supplier_name' => 'Supplier '.$code,
            'is_active' => true,
        ]);
    }

    private function purchase(
        SysUser $owner,
        Supplier $supplier,
        GoodsSupplier $mapping,
        string $number,
        string $date,
        string $status,
        int $quantity,
        int $conversion,
        string $price
    ): Purchase {
        $purchase = Purchase::query()->create([
            'supplier_id' => $supplier->supplier_id,
            'user_id' => $owner->user_id,
            'purchase_number' => $number,
            'purchase_date' => $date,
            'status' => $status,
            'total_amount' => number_format($quantity * (float) $price, 2, '.', ''),
        ]);
        $purchase->details()->create([
            'goods_id' => $mapping->goods_id,
            'goods_supplier_id' => $mapping->goods_supplier_id,
            'quantity' => $quantity,
            'conversion_quantity' => $conversion,
            'purchase_price' => $price,
            'subtotal' => number_format($quantity * (float) $price, 2, '.', ''),
        ]);

        return $purchase;
    }

    public function test_history_uses_posted_snapshots_and_compares_different_conversions(): void
    {
        $owner = SysUser::factory()->create(['hak_akses' => 'owner']);
        $product = $this->goods('HISTORY-A', false);
        $otherProduct = $this->goods('HISTORY-B');
        $firstSupplier = $this->supplier('RIM');
        $secondSupplier = $this->supplier('LEMBAR');
        $rim = GoodsSupplier::query()->create([
            'goods_id' => $product->goods->first()->goods_id,
            'supplier_id' => $firstSupplier->supplier_id,
            'conversion_quantity' => 500,
            'purchase_price' => '60000.00',
            'minimum_order_quantity' => 1,
            'is_active' => false,
        ]);
        $sheet = GoodsSupplier::query()->create([
            'goods_id' => $product->goods->first()->goods_id,
            'supplier_id' => $secondSupplier->supplier_id,
            'conversion_quantity' => 1,
            'purchase_price' => '130.00',
            'minimum_order_quantity' => 1,
            'is_active' => true,
        ]);
        $otherMapping = GoodsSupplier::query()->create([
            'goods_id' => $otherProduct->goods->first()->goods_id,
            'supplier_id' => $firstSupplier->supplier_id,
            'conversion_quantity' => 1,
            'purchase_price' => '10.00',
            'minimum_order_quantity' => 1,
            'is_active' => true,
        ]);

        $this->purchase($owner, $firstSupplier, $rim, 'PO-POSTED-RIM', '2026-12-20 10:00:00', 'posted', 2, 500, '60000.00');
        $this->purchase($owner, $secondSupplier, $sheet, 'PO-POSTED-SHEET', '2026-12-21 10:00:00', 'posted', 100, 1, '130.00');
        $this->purchase($owner, $firstSupplier, $rim, 'PO-DRAFT', '2026-12-22 10:00:00', 'draft', 1, 500, '60000.00');
        $this->purchase($owner, $firstSupplier, $rim, 'PO-CANCELLED', '2026-12-23 10:00:00', 'cancelled', 1, 500, '60000.00');
        $this->purchase($owner, $firstSupplier, $otherMapping, 'PO-OTHER-PRODUCT', '2026-12-19 10:00:00', 'posted', 1, 1, '10.00');

        $rim->update(['purchase_price' => '99999.00', 'conversion_quantity' => 1000]);

        $this->actingAs($owner)
            ->get(route('products.purchase-history', ['product_id' => $product->product_id]))
            ->assertOk()
            ->assertSeeInOrder(['PO-POSTED-SHEET', 'PO-POSTED-RIM'])
            ->assertSee('Rp 60.000,00')
            ->assertSee('Rp 120,0000')
            ->assertSee('Rp 130,0000')
            ->assertSee('1000')
            ->assertDontSee('Rp 99.999,00')
            ->assertDontSee('PO-DRAFT')
            ->assertDontSee('PO-CANCELLED')
            ->assertDontSee('PO-OTHER-PRODUCT');

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee(route('products.purchase-history', ['product_id' => $product->product_id]));
    }

    public function test_supplier_and_period_filters_apply_together(): void
    {
        $owner = SysUser::factory()->create(['hak_akses' => 'owner']);
        $product = $this->goods('FILTER-GOOD');
        $firstSupplier = $this->supplier('FILTER-A');
        $secondSupplier = $this->supplier('FILTER-B');

        foreach ([$firstSupplier, $secondSupplier] as $index => $supplier) {
            $mapping = GoodsSupplier::query()->create([
                'goods_id' => $product->goods->first()->goods_id,
                'supplier_id' => $supplier->supplier_id,
                'conversion_quantity' => 1,
                'purchase_price' => '100.00',
                'minimum_order_quantity' => 1,
                'is_active' => true,
            ]);
            $this->purchase($owner, $supplier, $mapping, 'PO-FILTER-'.$index, '2026-12-'.(20 + $index).' 10:00:00', 'posted', 1, 1, '100.00');
        }

        $this->actingAs($owner)
            ->get(route('products.purchase-history', [
                'product_id' => $product->product_id,
                'supplier_id' => $secondSupplier->supplier_id,
                'start_date' => '2026-12-21',
                'end_date' => '2026-12-21',
            ]))
            ->assertOk()
            ->assertSee('PO-FILTER-1')
            ->assertDontSee('PO-FILTER-0');

        $this->get(route('products.purchase-history', [
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-21',
        ]))->assertSessionHasErrors('end_date');
    }

    public function test_only_owner_can_view_purchase_price_history(): void
    {
        $this->get(route('products.purchase-history'))->assertRedirect('/login');

        $this->actingAs(SysUser::factory()->create(['hak_akses' => 'karywan']))
            ->get(route('products.purchase-history'))->assertForbidden();
    }
}
