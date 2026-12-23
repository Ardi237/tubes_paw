<?php

namespace Tests\Feature;

use App\Models\Good;
use App\Models\Product;
use App\Models\Sale;
use App\Models\ServiceVariant;
use App\Models\SysUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesDraftWebFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'owner'): SysUser
    {
        return SysUser::query()->create([
            'username' => $role.'-sales',
            'no_telepon' => '080000000091',
            'email' => $role.'-sales@example.com',
            'password' => 'password',
            'hak_akses' => $role,
            'is_active' => true,
        ]);
    }

    private function good(): Good
    {
        $product = Product::query()->create([
            'product_code' => 'WEB-GOOD',
            'product_name' => 'Kertas Web',
            'selling_price' => '1200.50',
            'product_type' => 'goods',
            'is_active' => true,
        ]);

        return $product->goods()->create([
            'stock_quantity' => 15,
            'average_cost' => '600.00',
            'minimum_stock' => 2,
            'is_active' => true,
        ]);
    }

    private function serviceVariant(): ServiceVariant
    {
        $product = Product::query()->create([
            'product_code' => 'WEB-SERVICE',
            'product_name' => 'Fotokopi Web',
            'selling_price' => '300.25',
            'product_type' => 'service',
            'is_active' => true,
        ]);
        $service = $product->service()->create([
            'unit_name' => 'lembar',
            'is_active' => true,
        ]);

        return $service->serviceVariants()->create([
            'variant_name' => 'Warna',
            'selling_price' => '450.25',
            'is_active' => true,
        ]);
    }

    public function test_sales_pages_require_login_and_are_available_to_both_roles(): void
    {
        $this->get(route('sales.index'))->assertRedirect(route('login'));

        $this->actingAs($this->user('owner'))
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('Buat Penjualan');

        auth()->logout();

        $this->actingAs($this->user('karywan'))
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('Buat Draft Penjualan')
            ->assertSee(route('sales.index'))
            ->assertDontSee(route('products.index'));
    }

    public function test_sales_form_has_live_total_controls_without_nan(): void
    {
        $owner = $this->user();
        $this->good();
        $this->serviceVariant();

        $this->actingAs($owner)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('Perkiraan total')
            ->assertSee('+ Tambah Item')
            ->assertSee('Simpan Draft')
            ->assertSee('Rp 0,00')
            ->assertDontSee('Rp NaN');
    }

    public function test_catalog_prices_with_more_than_two_decimals_are_rejected(): void
    {
        $owner = $this->user();

        $this->actingAs($owner)->post(route('products.store'), [
            'product_code' => 'INVALID-PRICE',
            'product_name' => 'Harga Tidak Valid',
            'selling_price' => '1000.999',
            'product_type' => 'goods',
            'minimum_stock' => 1,
            'is_active' => 1,
        ])->assertSessionHasErrors('selling_price');

        $this->assertDatabaseMissing('product', [
            'product_code' => 'INVALID-PRICE',
        ]);

        $serviceProduct = Product::query()->create([
            'product_code' => 'SERVICE-PRICE',
            'product_name' => 'Jasa Harga',
            'selling_price' => '1000.00',
            'product_type' => 'service',
            'is_active' => true,
        ]);
        $serviceProduct->service()->create([
            'unit_name' => 'lembar',
            'is_active' => true,
        ]);

        $this->post(route('products.variants.store', $serviceProduct), [
            'variant_name' => 'Presisi Salah',
            'selling_price' => '500.123',
        ])->assertSessionHasErrors('selling_price');

        $this->assertDatabaseCount('service_variants', 0);
    }

    public function test_karyawan_can_create_and_view_a_mixed_draft(): void
    {
        $user = $this->user('karywan');
        $good = $this->good();
        $variant = $this->serviceVariant();

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'sales_date' => '2026-12-24 10:30:00',
            'description' => 'Pesanan campuran web',
            'details' => [
                [
                    'item_type' => 'goods',
                    'item_id' => $good->goods_id,
                    'quantity' => 2,
                    'discount_amount' => '1.00',
                ],
                [
                    'item_type' => 'service',
                    'item_id' => $variant->service_variant_id,
                    'quantity' => 3,
                    'discount_amount' => '0.25',
                ],
            ],
        ]);

        $sale = Sale::query()->firstOrFail();

        $response->assertRedirect(route('sales.show', $sale));
        $this->assertSame('3750.50', $sale->total_amount);
        $this->assertSame(15, $good->fresh()->stock_quantity);
        $this->assertDatabaseCount('sales_detail', 2);
        $this->assertDatabaseCount('product_movements', 0);
        $this->assertDatabaseCount('transactions', 0);

        $this->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('Kertas Web')
            ->assertSee('Fotokopi Web')
            ->assertSee('Draft ini belum memengaruhi stok atau saldo akun.');
    }

    public function test_owner_can_replace_and_cancel_a_draft_from_the_web(): void
    {
        $owner = $this->user();
        $good = $this->good();
        $variant = $this->serviceVariant();

        $this->actingAs($owner)->post(route('sales.store'), [
            'sales_date' => '2026-12-24 11:00:00',
            'details' => [[
                'item_type' => 'goods',
                'item_id' => $good->goods_id,
                'quantity' => 1,
            ]],
        ])->assertSessionHasNoErrors();

        $sale = Sale::query()->firstOrFail();

        $this->put(route('sales.update', $sale), [
            'sales_date' => '2026-12-24 12:00:00',
            'description' => 'Diganti melalui UI',
            'details' => [[
                'item_type' => 'service',
                'item_id' => $variant->service_variant_id,
                'quantity' => 2,
            ]],
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertDatabaseCount('sales_goods', 0);
        $this->assertDatabaseCount('sales_services', 1);
        $this->assertSame('900.50', $sale->fresh()->total_amount);

        $this->post(route('sales.cancel', $sale))
            ->assertRedirect(route('sales.show', $sale));

        $this->assertSame(Sale::STATUS_CANCELLED, $sale->fresh()->status);
        $this->assertDatabaseCount('sales_detail', 1);
    }

    public function test_non_draft_sale_cannot_open_edit_page_or_be_updated(): void
    {
        $owner = $this->user();
        $good = $this->good();

        $this->actingAs($owner)->post(route('sales.store'), [
            'sales_date' => '2026-12-24 13:00:00',
            'details' => [[
                'item_type' => 'goods',
                'item_id' => $good->goods_id,
                'quantity' => 1,
            ]],
        ]);

        $sale = Sale::query()->firstOrFail();
        $sale->update(['status' => Sale::STATUS_POSTED]);

        $this->get(route('sales.edit', $sale))->assertStatus(409);

        $this->put(route('sales.update', $sale), [
            'sales_date' => '2026-12-24 14:00:00',
            'details' => [[
                'item_type' => 'goods',
                'item_id' => $good->goods_id,
                'quantity' => 2,
            ]],
        ])->assertSessionHasErrors('status');

        $this->assertSame('1200.50', $sale->fresh()->total_amount);
    }

    public function test_draft_does_not_have_an_invoice_yet(): void
    {
        $owner = $this->user();
        $good = $this->good();

        $this->actingAs($owner)->post(route('sales.store'), [
            'sales_date' => '2026-12-24 15:00:00',
            'details' => [[
                'item_type' => 'goods',
                'item_id' => $good->goods_id,
                'quantity' => 1,
            ]],
        ]);

        $sale = Sale::query()->firstOrFail();

        $this->get(route('sales.invoice', $sale))->assertStatus(409);
    }
}
