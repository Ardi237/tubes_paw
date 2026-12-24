<?php

namespace Tests\Feature;

use App\Models\GoodsSupplier;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SysUser;
use App\Models\TransactionType;
use App\Services\PurchaseService;
use App\Services\Reports\FinanceReportService;
use App\Services\Reports\SalesReportService;
use App\Services\Reports\StockReportService;
use App\Services\SaleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportingConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-23 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function fixture(): array
    {
        $this->seed(DatabaseSeeder::class);
        $owner = SysUser::query()->where('username', 'owner')->firstOrFail();
        $account = $owner->accounts()->firstOrFail();
        $product = Product::query()->create([
            'product_code' => 'REPORT-GOOD',
            'product_name' => 'Kertas Laporan',
            'selling_price' => '1000.00',
            'product_type' => 'goods',
            'is_active' => true,
        ]);
        $good = $product->goods()->create([
            'stock_quantity' => 10,
            'average_cost' => '400.00',
            'minimum_stock' => 2,
            'is_active' => true,
        ]);

        return compact('owner', 'account', 'good');
    }

    private function createSale(SysUser $owner, int $goodsId, int $quantity = 2)
    {
        return app(SaleService::class)->createDraft([
            'sales_date' => '2026-12-23 10:00:00',
            'description' => 'Penjualan laporan',
            'details' => [[
                'item_type' => 'goods',
                'item_id' => $goodsId,
                'quantity' => $quantity,
            ]],
        ], $owner->user_id);
    }

    private function filters(?string $search = null): array
    {
        return [
            'start_date' => '2026-12-23',
            'end_date' => '2026-12-23',
            'search' => $search,
            'source_type' => null,
            'account_id' => null,
            'transaction_type_id' => null,
            'transaction_categories_id' => null,
        ];
    }

    public function test_dashboard_report_finance_and_csv_use_the_same_posted_sales_total(): void
    {
        ['owner' => $owner, 'account' => $account, 'good' => $good] = $this->fixture();
        $postedSale = $this->createSale($owner, $good->goods_id);
        app(SaleService::class)->submit($postedSale, $account->account_id);
        $draftSale = $this->createSale($owner, $good->goods_id, 1);
        $filters = $this->filters();

        $salesSummary = app(SalesReportService::class)->summary($filters);
        $salesMoneyIn = app(SalesReportService::class)->salesMoneyIn($filters);

        $this->assertSame('2000', (string) $salesSummary->total_sales);
        $this->assertSame('2000', $salesMoneyIn);
        $this->assertSame(1, (int) $salesSummary->transaction_count);

        $query = ['start_date' => '2026-12-23', 'end_date' => '2026-12-23'];
        $this->actingAs($owner)
            ->get(route('owner.dashboard', $query))
            ->assertOk()
            ->assertViewHas('salesSummary', fn ($summary) => (float) $summary->total_sales === 2000.0);

        $this->get(route('inventory.dashboard', $query))
            ->assertOk()
            ->assertViewHas('sales', fn ($summary) => (float) $summary->total_sales === 2000.0);

        $this->get(route('inventory.sales-report', [...$query, 'search' => $postedSale->sales_number]))
            ->assertOk()
            ->assertSee($postedSale->sales_number)
            ->assertDontSee($draftSale->sales_number);

        $csv = $this->get(route('inventory.sales-export', $query));
        $csv->assertOk();
        $content = $csv->streamedContent();

        $this->assertStringContainsString($postedSale->sales_number, $content);
        $this->assertStringNotContainsString($draftSale->sales_number, $content);
        $this->assertStringContainsString('2000.00', $content);
    }

    public function test_stock_card_contains_purchase_and_sale_references_with_a_valid_chain(): void
    {
        ['owner' => $owner, 'account' => $account, 'good' => $good] = $this->fixture();
        $supplier = Supplier::query()->create([
            'supplier_code' => 'REPORT-SUP',
            'supplier_name' => 'Supplier Laporan',
            'is_active' => true,
        ]);
        $mapping = GoodsSupplier::query()->create([
            'goods_id' => $good->goods_id,
            'supplier_id' => $supplier->supplier_id,
            'conversion_quantity' => 1,
            'purchase_price' => '500.00',
            'minimum_order_quantity' => 1,
            'is_active' => true,
        ]);
        $purchase = app(PurchaseService::class)->createDraft([
            'supplier_id' => $supplier->supplier_id,
            'purchase_date' => '2026-12-23 08:00:00',
            'details' => [[
                'goods_supplier_id' => $mapping->goods_supplier_id,
                'quantity' => 2,
                'purchase_price' => '500.00',
            ]],
        ], $owner->user_id);
        app(PurchaseService::class)->submit($purchase, $account->account_id);

        $sale = $this->createSale($owner, $good->goods_id, 3);
        app(SaleService::class)->submit($sale, $account->account_id);

        $filters = $this->filters();
        $movements = app(StockReportService::class)->query($filters)->get()->sortBy('product_movement_id')->values();

        $this->assertCount(2, $movements);
        $this->assertSame('PURCHASE', $movements[0]->source_type);
        $this->assertSame($purchase->purchase_number, $movements[0]->purchase_number);
        $this->assertSame('SALE', $movements[1]->source_type);
        $this->assertSame($sale->sales_number, $movements[1]->sales_number);
        $this->assertSame($movements[0]->stock_after, $movements[1]->stock_before);
        $this->assertSame(9, $movements[1]->stock_after);
        $this->assertSame(9, $good->fresh()->stock_quantity);

        $purchaseFilter = [...$filters, 'source_type' => 'PURCHASE'];
        $this->actingAs($owner)
            ->get(route('inventory.stock-card', array_filter($purchaseFilter)))
            ->assertOk()
            ->assertSee($purchase->purchase_number)
            ->assertDontSee($sale->sales_number);

        $csv = $this->get(route('inventory.stock-export', ['start_date' => '2026-12-23', 'end_date' => '2026-12-23']));
        $content = $csv->streamedContent();
        $this->assertStringContainsString($purchase->purchase_number, $content);
        $this->assertStringContainsString($sale->sales_number, $content);
    }

    public function test_finance_filters_and_csv_match_the_selected_transaction_type(): void
    {
        ['owner' => $owner, 'account' => $account, 'good' => $good] = $this->fixture();
        $sale = $this->createSale($owner, $good->goods_id);
        app(SaleService::class)->submit($sale, $account->account_id);
        $incomeType = TransactionType::query()->where('transaction_type_code', 'IN')->firstOrFail();
        $filters = [...$this->filters(), 'transaction_type_id' => $incomeType->transaction_type_id];

        $summary = app(FinanceReportService::class)->summary($filters);

        $this->assertSame(2000.0, (float) $summary->total_money_in);
        $this->assertSame(0.0, (float) $summary->total_money_out);

        $query = array_filter([
            'start_date' => $filters['start_date'],
            'end_date' => $filters['end_date'],
            'transaction_type_id' => $filters['transaction_type_id'],
        ]);
        $this->actingAs($owner)
            ->get(route('finance.index', $query))
            ->assertOk()
            ->assertSee($sale->sales_number)
            ->assertSee('Rp 2.000');

        $csv = $this->get(route('finance.export', $query));
        $content = $csv->streamedContent();
        $this->assertStringContainsString($sale->sales_number, $content);
        $this->assertStringContainsString('2000.00', $content);
    }
}
