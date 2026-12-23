<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SysUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryReportTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'owner'): SysUser
    {
        return SysUser::query()->create([
            'username' => $role.'-inventory',
            'no_telepon' => '080000000003',
            'email' => $role.'-inventory@example.com',
            'password' => 'password',
            'hak_akses' => $role,
            'is_active' => true,
        ]);
    }

    private function lowStockProduct(string $code, bool $active): Product
    {
        $product = Product::query()->create([
            'product_code' => $code,
            'product_name' => "Produk $code",
            'selling_price' => 10000,
            'product_type' => 'goods',
            'is_active' => $active,
        ]);

        $product->goods()->create([
            'stock_quantity' => 1,
            'average_cost' => 5000,
            'minimum_stock' => 5,
            'is_active' => true,
        ]);

        return $product;
    }

    public function test_inventory_reports_require_authentication(): void
    {
        $this->get('/inventory/dashboard')->assertRedirect('/login');
        $this->get('/inventory/sales-report/export')->assertRedirect('/login');
    }

    public function test_owner_and_karyawan_can_view_inventory(): void
    {
        $this->actingAs($this->user())
            ->get('/inventory/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Persediaan');

        auth()->logout();

        $this->actingAs($this->user('karywan'))
            ->get('/inventory/stock-card')
            ->assertOk()
            ->assertSee('Kartu Stok Barang');
    }

    public function test_invalid_or_reversed_date_range_is_rejected(): void
    {
        $this->actingAs($this->user());

        $this->get('/inventory/sales-report?start_date=bukan-tanggal')
            ->assertSessionHasErrors('start_date');

        $this->get('/inventory/sales-report?start_date=2026-12-20&end_date=2026-12-01')
            ->assertSessionHasErrors('end_date');
    }

    public function test_low_stock_only_lists_active_products(): void
    {
        $this->actingAs($this->user());
        $this->lowStockProduct('AKTIF-01', true);
        $this->lowStockProduct('NONAKTIF-01', false);

        $this->get('/inventory/low-stock')
            ->assertOk()
            ->assertSee('AKTIF-01')
            ->assertDontSee('NONAKTIF-01');

        $this->get('/inventory/dashboard')
            ->assertOk()
            ->assertSee('Jumlah Produk')
            ->assertSee('<div class="metric-value">1</div>', false);
    }

    public function test_empty_sales_report_can_be_exported_without_writing_data(): void
    {
        $this->actingAs($this->user());
        $counts = [
            'sales' => DB::table('sales')->count(),
            'movements' => DB::table('product_movements')->count(),
            'transactions' => DB::table('transactions')->count(),
        ];

        $this->get('/inventory/sales-report')
            ->assertOk()
            ->assertSee('Belum ada data penjualan');

        $response = $this->get('/inventory/sales-report/export?start_date=2026-12-01&end_date=2026-12-31');
        $response->assertOk();
        $this->assertStringContainsString('Nomor Penjualan', $response->streamedContent());

        $this->assertSame($counts['sales'], DB::table('sales')->count());
        $this->assertSame($counts['movements'], DB::table('product_movements')->count());
        $this->assertSame($counts['transactions'], DB::table('transactions')->count());
    }
}
