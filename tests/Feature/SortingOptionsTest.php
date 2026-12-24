<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SysUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SortingOptionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-25 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function product(string $code, string $name, string $price = '10.00'): Product
    {
        return Product::query()->create([
            'product_code' => $code,
            'product_name' => $name,
            'selling_price' => $price,
            'product_type' => 'goods',
            'is_active' => true,
        ]);
    }

    private function supplier(string $code, string $name): Supplier
    {
        return Supplier::query()->create([
            'supplier_code' => $code,
            'supplier_name' => $name,
            'is_active' => true,
        ]);
    }

    private function purchase(SysUser $owner, Supplier $supplier, string $number, string $total): Purchase
    {
        return Purchase::query()->create([
            'supplier_id' => $supplier->supplier_id,
            'user_id' => $owner->user_id,
            'purchase_number' => $number,
            'purchase_date' => '2026-12-20 09:00:00',
            'status' => 'posted',
            'total_amount' => $total,
        ]);
    }

    public function test_product_and_supplier_sort_keep_search_across_two_pages_and_reject_unknown_sort(): void
    {
        $owner = SysUser::factory()->create(['hak_akses' => 'owner']);

        for ($index = 1; $index <= 11; $index++) {
            $this->product(sprintf('ORDER-P-%02d', $index), sprintf('Item %02d', $index));
            $this->supplier(sprintf('ORDER-S-%02d', $index), sprintf('Pemasok %02d', $index));
        }

        $productFilters = ['search' => 'ORDER-P-', 'type' => 'goods', 'sort' => 'name_desc'];
        $this->actingAs($owner)
            ->get(route('products.index', $productFilters))
            ->assertOk()
            ->assertSee('aria-label="Halaman daftar"', false)
            ->assertSee('page=2', false)
            ->assertSee('sort=name_desc', false)
            ->assertViewHas('products', fn ($page) => $page->first()->product_code === 'ORDER-P-11'
                && $page->count() === 10
                && str_contains($page->url(2), 'sort=name_desc')
                && str_contains($page->url(2), 'type=goods')
                && str_contains($page->url(2), 'search=ORDER-P-'));

        $this->get(route('products.index', [...$productFilters, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('products', fn ($page) => $page->count() === 1
                && $page->first()->product_code === 'ORDER-P-01');

        $this->get(route('products.index', ['search' => 'ORDER-P-', 'sort' => 'not-a-column']))
            ->assertOk()
            ->assertViewHas('sort', 'name_asc')
            ->assertViewHas('products', fn ($page) => $page->first()->product_code === 'ORDER-P-01'
                && str_contains($page->url(2), 'sort=name_asc'));

        $supplierFilters = ['search' => 'ORDER-S-', 'sort' => 'name_desc'];
        $this->get(route('suppliers.index', $supplierFilters))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('sort=name_desc', false)
            ->assertViewHas('suppliers', fn ($page) => $page->first()->supplier_code === 'ORDER-S-11'
                && str_contains($page->url(2), 'sort=name_desc')
                && str_contains($page->url(2), 'search=ORDER-S-'));

        $this->get(route('suppliers.index', [...$supplierFilters, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('suppliers', fn ($page) => $page->count() === 1
                && $page->first()->supplier_code === 'ORDER-S-01');

        $this->get(route('suppliers.index', ['sort' => 'not-a-column']))
            ->assertOk()
            ->assertViewHas('sort', 'name_asc');
    }

    public function test_purchase_sort_keeps_supplier_filter_across_two_pages(): void
    {
        $owner = SysUser::factory()->create(['hak_akses' => 'owner']);
        $supplier = $this->supplier('ORDER-SUP', 'Supplier Urutan');

        for ($index = 1; $index <= 11; $index++) {
            $this->purchase($owner, $supplier, sprintf('PO-ORDER-%02d', $index), sprintf('%d.00', $index));
        }

        $filters = ['supplier_id' => $supplier->supplier_id, 'sort' => 'total_asc'];
        $this->actingAs($owner)
            ->get(route('purchases.index', $filters))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('sort=total_asc', false)
            ->assertSee('supplier_id='.$supplier->supplier_id, false)
            ->assertViewHas('purchases', fn ($page) => $page->first()->purchase_number === 'PO-ORDER-01'
                && $page->count() === 10
                && str_contains($page->url(2), 'sort=total_asc')
                && str_contains($page->url(2), 'supplier_id='.$supplier->supplier_id));

        $this->get(route('purchases.index', [...$filters, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('purchases', fn ($page) => $page->count() === 1
                && $page->first()->purchase_number === 'PO-ORDER-11');

        $this->get(route('purchases.index', ['sort' => 'not-a-column']))
            ->assertOk()
            ->assertViewHas('sort', 'date_desc')
            ->assertViewHas('purchases', fn ($page) => $page->first()->purchase_number === 'PO-ORDER-11');
    }

    public function test_history_and_statistics_sort_stably_across_two_pages(): void
    {
        $owner = SysUser::factory()->create(['hak_akses' => 'owner']);
        $supplier = $this->supplier('ORDER-HISTORY', 'Supplier Histori');
        $historyProduct = $this->product('ORDER-HISTORY', 'Barang Histori');
        $historyGood = $historyProduct->goods()->create([
            'stock_quantity' => 0,
            'average_cost' => '0.00',
            'minimum_stock' => 0,
            'is_active' => true,
        ]);

        for ($index = 1; $index <= 16; $index++) {
            $purchase = $this->purchase($owner, $supplier, sprintf('PO-HISTORY-%02d', $index), sprintf('%d.00', $index));
            $purchase->details()->create([
                'goods_id' => $historyGood->goods_id,
                'quantity' => 1,
                'conversion_quantity' => 1,
                'purchase_price' => sprintf('%d.00', $index),
                'subtotal' => sprintf('%d.00', $index),
            ]);

            $product = $this->product(sprintf('ORDER-STAT-%02d', $index), sprintf('Stat %02d', $index));
            $good = $product->goods()->create([
                'stock_quantity' => 0,
                'average_cost' => '0.00',
                'minimum_stock' => 0,
                'is_active' => true,
            ]);
            $sale = Sale::query()->create([
                'user_id' => $owner->user_id,
                'sales_number' => sprintf('SAL-ORDER-%02d', $index),
                'sales_date' => '2026-12-20 10:00:00',
                'status' => 'posted',
                'total_amount' => sprintf('%d.00', $index),
            ]);
            $detail = $sale->details()->create([
                'quantity' => 1,
                'unit_price' => sprintf('%d.00', $index),
                'discount_amount' => '0.00',
                'subtotal' => sprintf('%d.00', $index),
            ]);
            $detail->saleGood()->create(['goods_id' => $good->goods_id, 'unit_cost' => '0.00']);
        }

        $historyFilters = [
            'product_id' => $historyProduct->product_id,
            'supplier_id' => $supplier->supplier_id,
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-20',
            'sort' => 'price_asc',
        ];
        $this->actingAs($owner)
            ->get(route('products.purchase-history', $historyFilters))
            ->assertOk()
            ->assertViewHas('history', fn ($page) => $page->first()->purchase_number === 'PO-HISTORY-01'
                && $page->count() === 15
                && str_contains($page->url(2), 'sort=price_asc')
                && str_contains($page->url(2), 'supplier_id='.$supplier->supplier_id));

        $this->get(route('products.purchase-history', [...$historyFilters, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('history', fn ($page) => $page->count() === 1
                && $page->first()->purchase_number === 'PO-HISTORY-16');

        $this->get(route('products.purchase-history', [...$historyFilters, 'sort' => 'not-a-column']))
            ->assertOk()
            ->assertViewHas('filters', fn ($filters) => $filters['sort'] === 'date_desc');

        $statsFilters = [
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-20',
            'product_type' => 'goods',
            'sort' => 'revenue_asc',
        ];
        $this->get(route('inventory.product-sales-report', $statsFilters))
            ->assertOk()
            ->assertViewHas('products', fn ($page) => $page->first()->product_code === 'ORDER-STAT-01'
                && $page->count() === 15
                && str_contains($page->url(2), 'sort=revenue_asc')
                && str_contains($page->url(2), 'product_type=goods'));

        $this->get(route('inventory.product-sales-report', [...$statsFilters, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('products', fn ($page) => $page->count() === 1
                && $page->first()->product_code === 'ORDER-STAT-16');

        $this->get(route('inventory.product-sales-report', [...$statsFilters, 'sort' => 'not-a-column']))
            ->assertOk()
            ->assertViewHas('filters', fn ($filters) => $filters['sort'] === 'revenue_desc');
    }
}
