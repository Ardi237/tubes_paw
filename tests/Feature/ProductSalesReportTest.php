<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SysUser;
use App\Services\Reports\ProductSalesReportService;
use App\Services\SaleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductSalesReportTest extends TestCase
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

    private function goodsProduct(string $code, string $price = '100.25'): Product
    {
        $product = Product::query()->create([
            'product_code' => $code,
            'product_name' => 'Barang '.$code,
            'selling_price' => $price,
            'product_type' => 'goods',
            'is_active' => true,
        ]);
        $product->goods()->create([
            'stock_quantity' => 20,
            'average_cost' => '40.00',
            'minimum_stock' => 2,
            'is_active' => true,
        ]);

        return $product->load('goods');
    }

    private function serviceProduct(string $code): Product
    {
        $product = Product::query()->create([
            'product_code' => $code,
            'product_name' => 'Jasa '.$code,
            'selling_price' => '30.00',
            'product_type' => 'service',
            'is_active' => true,
        ]);
        $service = $product->service()->create(['unit_name' => 'lembar', 'is_active' => true]);
        $service->serviceVariants()->create(['variant_name' => 'Warna', 'selling_price' => '30.00', 'is_active' => true]);
        $service->serviceVariants()->create(['variant_name' => 'Hitam Putih', 'selling_price' => '20.00', 'is_active' => true]);

        return $product->load('service.serviceVariants');
    }

    private function draft(SysUser $owner, string $date, array $details)
    {
        return app(SaleService::class)->createDraft([
            'sales_date' => $date,
            'details' => $details,
        ], $owner->user_id);
    }

    public function test_posted_goods_and_service_variants_aggregate_by_product_without_double_frequency(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = SysUser::query()->where('username', 'owner')->firstOrFail();
        $accountId = $owner->accounts()->firstOrFail()->account_id;
        $good = $this->goodsProduct('STAT-GOOD');
        $service = $this->serviceProduct('STAT-SERVICE');
        $goodId = $good->goods->first()->goods_id;
        $variants = $service->service->serviceVariants;

        $mixed = $this->draft($owner, '2026-12-20 10:00:00', [
            ['item_type' => 'goods', 'item_id' => $goodId, 'quantity' => 2, 'discount_amount' => '0.50'],
            ['item_type' => 'service', 'item_id' => $variants[0]->service_variant_id, 'quantity' => 2, 'discount_amount' => '5.00'],
            ['item_type' => 'service', 'item_id' => $variants[1]->service_variant_id, 'quantity' => 1],
        ]);
        app(SaleService::class)->submit($mixed, $accountId);

        $serviceOnly = $this->draft($owner, '2026-12-21 10:00:00', [
            ['item_type' => 'service', 'item_id' => $variants[0]->service_variant_id, 'quantity' => 1],
        ]);
        app(SaleService::class)->submit($serviceOnly, $accountId);

        $this->draft($owner, '2026-12-22 10:00:00', [
            ['item_type' => 'goods', 'item_id' => $goodId, 'quantity' => 5],
            ['item_type' => 'service', 'item_id' => $variants[0]->service_variant_id, 'quantity' => 5],
        ]);

        $outside = $this->draft($owner, '2026-11-30 10:00:00', [
            ['item_type' => 'service', 'item_id' => $variants[0]->service_variant_id, 'quantity' => 1],
        ]);
        app(SaleService::class)->submit($outside, $accountId);

        $filters = ['start_date' => '2026-12-20', 'end_date' => '2026-12-21', 'product_type' => null];
        $rows = app(ProductSalesReportService::class)->query($filters)->get()->keyBy('product_id');

        $this->assertCount(2, $rows);
        $this->assertSame(2, (int) $rows[$good->product_id]->units_sold);
        $this->assertSame(1, (int) $rows[$good->product_id]->sales_frequency);
        $this->assertSame('200.00', number_format((float) $rows[$good->product_id]->revenue, 2, '.', ''));
        $this->assertSame(4, (int) $rows[$service->product_id]->units_sold);
        $this->assertSame(2, (int) $rows[$service->product_id]->sales_frequency);
        $this->assertSame('105.00', number_format((float) $rows[$service->product_id]->revenue, 2, '.', ''));

        $detailTotal = DB::table('sales_detail')
            ->join('sales', 'sales.sales_id', '=', 'sales_detail.sales_id')
            ->where('sales.status', 'posted')
            ->whereDate('sales.sales_date', '>=', $filters['start_date'])
            ->whereDate('sales.sales_date', '<=', $filters['end_date'])
            ->sum('sales_detail.subtotal');
        $this->assertSame('305.00', number_format((float) $detailTotal, 2, '.', ''));
        $this->assertSame('305.00', number_format((float) $rows->sum('revenue'), 2, '.', ''));
        $this->assertDatabaseHas('goods', ['goods_id' => $goodId, 'stock_quantity' => 18]);
        $this->assertDatabaseCount('product_movements', 1);

        $good->update(['is_active' => false]);
        $this->actingAs($owner)
            ->get(route('inventory.product-sales-report', $filters))
            ->assertOk()
            ->assertSee('Barang STAT-GOOD')
            ->assertSee('Jasa STAT-SERVICE')
            ->assertSee('Rp 105,00');
    }

    public function test_type_filter_and_empty_state_work_for_both_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = SysUser::query()->where('username', 'owner')->firstOrFail();
        $accountId = $owner->accounts()->firstOrFail()->account_id;
        $good = $this->goodsProduct('FILTER-GOOD');
        $service = $this->serviceProduct('FILTER-SERVICE');

        $sale = $this->draft($owner, '2026-12-20 10:00:00', [
            ['item_type' => 'goods', 'item_id' => $good->goods->first()->goods_id, 'quantity' => 1],
            ['item_type' => 'service', 'item_id' => $service->service->serviceVariants->first()->service_variant_id, 'quantity' => 1],
        ]);
        app(SaleService::class)->submit($sale, $accountId);

        $this->actingAs($owner)
            ->get(route('inventory.product-sales-report', ['product_type' => 'goods']))
            ->assertOk()
            ->assertSee('Barang FILTER-GOOD')
            ->assertDontSee('Jasa FILTER-SERVICE');

        $employee = SysUser::factory()->create(['hak_akses' => 'karywan']);
        $this->actingAs($employee)
            ->get(route('inventory.product-sales-report', ['product_type' => 'service']))
            ->assertOk()
            ->assertSee('Jasa FILTER-SERVICE')
            ->assertDontSee('Barang FILTER-GOOD')
            ->assertDontSee(route('products.show', $service));

        $this->get(route('inventory.product-sales-report', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-02',
        ]))->assertOk()->assertSee('Belum ada penjualan posted');
    }

    public function test_invalid_filters_and_guest_access_are_rejected(): void
    {
        $this->get(route('inventory.product-sales-report'))->assertRedirect('/login');

        $this->actingAs(SysUser::factory()->create(['hak_akses' => 'owner']))
            ->get(route('inventory.product-sales-report', [
                'start_date' => '2026-12-22',
                'end_date' => '2026-12-21',
            ]))->assertSessionHasErrors('end_date');

        $this->get(route('inventory.product-sales-report', ['product_type' => 'invalid']))
            ->assertSessionHasErrors('product_type');
    }
}
