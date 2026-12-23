<?php

namespace Tests\Feature;

use App\Models\GoodsSupplier;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SysUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPurchaseModuleTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'owner'): SysUser
    {
        return SysUser::query()->create([
            'username' => $role.'-catalog',
            'no_telepon' => '080000000002',
            'email' => $role.'-catalog@example.com',
            'password' => 'password',
            'hak_akses' => $role,
            'is_active' => true,
        ]);
    }

    private function goods(string $code = 'BRG-001'): Product
    {
        $product = Product::query()->create([
            'product_code' => $code,
            'product_name' => 'Kertas A4',
            'selling_price' => 50000,
            'product_type' => 'goods',
            'is_active' => true,
        ]);

        $product->goods()->create([
            'stock_quantity' => 0,
            'average_cost' => 0,
            'minimum_stock' => 5,
            'is_active' => true,
        ]);

        return $product->load('goods');
    }

    private function supplier(string $code = 'SUP-001'): Supplier
    {
        return Supplier::query()->create([
            'supplier_code' => $code,
            'supplier_name' => 'Supplier Utama',
            'is_active' => true,
        ]);
    }

    public function test_catalog_routes_only_allow_owner(): void
    {
        $this->get('/products')->assertRedirect('/login');

        $this->actingAs($this->user('karywan'))
            ->get('/products')
            ->assertForbidden();
    }

    public function test_owner_can_create_goods_and_service_with_their_details(): void
    {
        $this->actingAs($this->user());

        $this->post('/products', [
            'product_code' => 'BRG-002',
            'product_name' => 'Tinta Printer',
            'selling_price' => 75000,
            'product_type' => 'goods',
            'minimum_stock' => 3,
            'is_active' => 1,
        ])->assertRedirectToRoute('products.index');

        $this->post('/products', [
            'product_code' => 'JS-001',
            'product_name' => 'Fotokopi',
            'selling_price' => 500,
            'product_type' => 'service',
            'unit_name' => 'lembar',
            'is_active' => 1,
        ])->assertRedirectToRoute('products.index');

        $this->assertDatabaseHas('goods', ['minimum_stock' => 3]);
        $this->assertDatabaseHas('services', ['unit_name' => 'lembar']);
    }

    public function test_owner_can_update_goods_without_sending_product_type(): void
    {
        $this->actingAs($this->user());
        $product = $this->goods();

        $this->put(route('products.update', $product), [
            'product_code' => $product->product_code,
            'product_name' => 'Kertas A4 Premium',
            'selling_price' => 55000,
            'minimum_stock' => 10,
            'is_active' => 1,
        ])->assertRedirectToRoute('products.index');

        $this->assertDatabaseHas('goods', [
            'product_id' => $product->product_id,
            'minimum_stock' => 10,
        ]);
    }

    public function test_service_variant_can_be_deactivated(): void
    {
        $this->actingAs($this->user());
        $product = Product::query()->create([
            'product_code' => 'JS-002',
            'product_name' => 'Cetak Foto',
            'selling_price' => 10000,
            'product_type' => 'service',
            'is_active' => true,
        ]);
        $service = $product->service()->create([
            'unit_name' => 'lembar',
            'is_active' => true,
        ]);
        $variant = $service->serviceVariants()->create([
            'variant_name' => '4R',
            'selling_price' => 10000,
            'is_active' => true,
        ]);

        $this->delete(route('products.variants.destroy', [$product, $variant]))
            ->assertRedirect();

        $this->assertDatabaseHas('service_variants', [
            'service_variant_id' => $variant->service_variant_id,
            'is_active' => false,
        ]);
    }

    public function test_supplier_mapping_and_purchase_draft_are_saved_atomically(): void
    {
        $owner = $this->user();
        $this->actingAs($owner);
        $product = $this->goods();
        $supplier = $this->supplier();

        $this->post(route('suppliers.goods.store', $supplier), [
            'goods_id' => $product->goods->first()->goods_id,
            'conversion_quantity' => 1,
            'purchase_price' => 12000.50,
            'minimum_order_quantity' => 2,
        ])->assertRedirect();

        $mapping = GoodsSupplier::query()->firstOrFail();

        $this->post(route('purchases.store'), [
            'supplier_id' => $supplier->supplier_id,
            'purchase_date' => '2026-12-16 10:00:00',
            'details' => [[
                'goods_supplier_id' => $mapping->goods_supplier_id,
                'quantity' => 2,
                'purchase_price' => 12000.50,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('purchases', [
            'supplier_id' => $supplier->supplier_id,
            'user_id' => $owner->user_id,
            'status' => 'draft',
            'total_amount' => 24001,
        ]);
        $this->assertDatabaseHas('purchase_details', [
            'goods_supplier_id' => $mapping->goods_supplier_id,
            'quantity' => 2,
            'subtotal' => 24001,
        ]);
    }

    public function test_purchase_rejects_mapping_from_another_supplier_without_partial_data(): void
    {
        $this->actingAs($this->user());
        $product = $this->goods();
        $firstSupplier = $this->supplier();
        $secondSupplier = $this->supplier('SUP-002');
        $mapping = GoodsSupplier::query()->create([
            'goods_id' => $product->goods->first()->goods_id,
            'supplier_id' => $firstSupplier->supplier_id,
            'conversion_quantity' => 1,
            'purchase_price' => 10000,
            'minimum_order_quantity' => 1,
            'is_active' => true,
        ]);

        $this->post(route('purchases.store'), [
            'supplier_id' => $secondSupplier->supplier_id,
            'purchase_date' => '2026-12-16 10:00:00',
            'details' => [[
                'goods_supplier_id' => $mapping->goods_supplier_id,
                'quantity' => 1,
            ]],
        ])->assertSessionHasErrors('details.0.goods_supplier_id');

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('purchase_details', 0);
    }
}
