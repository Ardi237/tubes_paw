<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SysUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogDetailPagesTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): SysUser
    {
        return SysUser::factory()->create(['hak_akses' => 'owner']);
    }

    public function test_owner_can_view_inactive_good_and_supplier_with_their_mapping(): void
    {
        $owner = $this->owner();
        $product = Product::query()->create([
            'product_code' => 'P-DETAIL',
            'product_name' => 'Kertas Riwayat',
            'selling_price' => '5000.00',
            'product_type' => 'goods',
            'is_active' => false,
        ]);
        $good = $product->goods()->create([
            'stock_quantity' => 7,
            'average_cost' => '3000.00',
            'minimum_stock' => 2,
            'is_active' => false,
        ]);
        $supplier = Supplier::query()->create([
            'supplier_code' => 'S-DETAIL',
            'supplier_name' => 'Pemasok Riwayat',
            'is_active' => false,
        ]);
        $supplier->goodsSuppliers()->create([
            'goods_id' => $good->goods_id,
            'supplier_product_code' => 'PAP-01',
            'conversion_quantity' => 1,
            'purchase_price' => '3100.00',
            'minimum_order_quantity' => 2,
            'is_active' => false,
        ]);

        $this->actingAs($owner)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Kertas Riwayat')
            ->assertSee('Stok Minimum')
            ->assertSee('Pemasok Riwayat')
            ->assertSee(route('suppliers.show', $supplier));

        $this->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('Pemasok Riwayat')
            ->assertSee('PAP-01')
            ->assertSee('Kertas Riwayat')
            ->assertSee(route('purchases.index', ['supplier_id' => $supplier->supplier_id]));

        $this->get(route('products.index'))->assertSee(route('products.show', $product));
        $this->get(route('suppliers.index'))->assertSee(route('suppliers.show', $supplier));
    }

    public function test_service_detail_shows_variants(): void
    {
        $product = Product::query()->create([
            'product_code' => 'J-DETAIL',
            'product_name' => 'Cetak Foto',
            'selling_price' => '10000.00',
            'product_type' => 'service',
            'is_active' => true,
        ]);
        $service = $product->service()->create(['unit_name' => 'lembar', 'is_active' => true]);
        $service->serviceVariants()->create([
            'variant_name' => 'Ukuran 4R',
            'selling_price' => '12000.00',
            'is_active' => false,
        ]);

        $this->actingAs($this->owner())
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Ukuran 4R')
            ->assertSee('lembar')
            ->assertSee('Nonaktif');
    }

    public function test_supplier_purchase_history_link_filters_the_list(): void
    {
        $owner = $this->owner();
        $supplier = Supplier::query()->create([
            'supplier_code' => 'S-HISTORY',
            'supplier_name' => 'Supplier Dipilih',
            'is_active' => false,
        ]);
        $other = Supplier::query()->create([
            'supplier_code' => 'S-OTHER',
            'supplier_name' => 'Supplier Lain',
            'is_active' => true,
        ]);

        foreach ([$supplier, $other] as $index => $item) {
            Purchase::query()->create([
                'supplier_id' => $item->supplier_id,
                'user_id' => $owner->user_id,
                'purchase_number' => 'PO-HISTORY-'.$index,
                'purchase_date' => '2026-12-24 09:00:00',
                'status' => 'draft',
                'total_amount' => '100.00',
            ]);
        }

        $this->actingAs($owner)
            ->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('PO-HISTORY-0')
            ->assertDontSee('PO-HISTORY-1');

        $this->get(route('purchases.index', ['supplier_id' => $supplier->supplier_id]))
            ->assertOk()
            ->assertSee('PO-HISTORY-0')
            ->assertDontSee('PO-HISTORY-1');
    }

    public function test_detail_pages_enforce_owner_access_and_missing_records_return_404(): void
    {
        $product = Product::query()->create([
            'product_code' => 'P-ACCESS',
            'product_name' => 'Barang Akses',
            'selling_price' => '1000.00',
            'product_type' => 'goods',
            'is_active' => true,
        ]);
        $supplier = Supplier::query()->create([
            'supplier_code' => 'S-ACCESS',
            'supplier_name' => 'Supplier Akses',
            'is_active' => true,
        ]);

        $this->get(route('products.show', $product))->assertRedirect('/login');
        $this->get(route('suppliers.show', $supplier))->assertRedirect('/login');

        $this->actingAs(SysUser::factory()->create(['hak_akses' => 'karywan']))
            ->get(route('products.show', $product))->assertForbidden();
        $this->get(route('suppliers.show', $supplier))->assertForbidden();

        $this->actingAs($this->owner())
            ->get(route('products.show', 999999))->assertNotFound();
        $this->get(route('suppliers.show', 999999))->assertNotFound();
    }
}
