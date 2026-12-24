<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SysUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HardeningBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_pages_and_exports_handle_empty_data(): void
    {
        $owner = SysUser::factory()->create(['hak_akses' => 'owner']);
        $this->actingAs($owner);

        $this->get(route('owner.dashboard'))->assertOk();
        $this->get(route('products.index'))->assertOk();
        $this->get(route('suppliers.index'))->assertOk();
        $this->get(route('purchases.index'))->assertOk();
        $this->get(route('sales.index'))->assertOk();
        $this->get(route('finance.index'))->assertOk();
        $this->get(route('inventory.stock-card'))->assertOk();
        $this->get(route('inventory.sales-report'))->assertOk();
        $this->get(route('finance.reconciliation'))->assertOk();

        $this->get(route('finance.export'))->assertOk();
        $this->get(route('inventory.stock-export'))->assertOk();
        $this->get(route('inventory.sales-export'))->assertOk();
    }

    public function test_product_listing_paginates_and_filters_many_records(): void
    {
        $owner = SysUser::factory()->create(['hak_akses' => 'owner']);

        for ($index = 1; $index <= 120; $index++) {
            Product::query()->create([
                'product_code' => sprintf('BULK-%03d', $index),
                'product_name' => sprintf('Produk Uji %03d', $index),
                'selling_price' => '1000.00',
                'product_type' => 'goods',
                'is_active' => true,
            ]);
        }

        $this->actingAs($owner)
            ->get(route('products.index'))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 120 && $products->count() === 10);

        $this->get(route('products.index', ['page' => 12]))
            ->assertOk()
            ->assertSee('BULK-120');

        $this->get(route('products.index', ['search' => 'BULK-073']))
            ->assertOk()
            ->assertSee('BULK-073')
            ->assertDontSee('BULK-072');
    }
}
