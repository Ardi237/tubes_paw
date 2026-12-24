<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SysUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PurchaseReportTest extends TestCase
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

    private function supplier(string $code): Supplier
    {
        return Supplier::query()->create([
            'supplier_code' => $code,
            'supplier_name' => 'Supplier '.$code,
            'is_active' => true,
        ]);
    }

    private function good(string $code): int
    {
        $product = Product::query()->create([
            'product_code' => $code,
            'product_name' => 'Barang '.$code,
            'selling_price' => '1000.00',
            'product_type' => 'goods',
            'is_active' => true,
        ]);

        return $product->goods()->create([
            'stock_quantity' => 0,
            'average_cost' => '0.00',
            'minimum_stock' => 0,
            'is_active' => true,
        ])->goods_id;
    }

    private function purchase(
        SysUser $owner,
        Supplier $supplier,
        string $number,
        string $date,
        string $status,
        string $total,
        array $goodIds
    ): Purchase {
        $purchase = Purchase::query()->create([
            'supplier_id' => $supplier->supplier_id,
            'user_id' => $owner->user_id,
            'purchase_number' => $number,
            'purchase_date' => $date,
            'status' => $status,
            'total_amount' => $total,
        ]);

        foreach ($goodIds as $goodId) {
            $purchase->details()->create([
                'goods_id' => $goodId,
                'quantity' => 1,
                'conversion_quantity' => 1,
                'purchase_price' => '1.00',
                'subtotal' => '1.00',
            ]);
        }

        return $purchase;
    }

    private function csvRows(string $content): array
    {
        return array_map('str_getcsv', preg_split('/\r\n|\r|\n/', trim($content)));
    }

    public function test_report_counts_each_posted_purchase_once_and_csv_matches_filters(): void
    {
        $owner = SysUser::factory()->create(['hak_akses' => 'owner']);
        $firstSupplier = $this->supplier('REPORT-A');
        $secondSupplier = $this->supplier('REPORT-B');
        $firstGood = $this->good('REPORT-1');
        $secondGood = $this->good('REPORT-2');

        $this->purchase($owner, $firstSupplier, 'PO-POSTED-A', '2026-12-20 09:00:00', 'posted', '150.50', [$firstGood, $secondGood, $firstGood]);
        $this->purchase($owner, $firstSupplier, 'PO-POSTED-B', '2026-12-21 09:00:00', 'posted', '25.25', [$firstGood]);
        $this->purchase($owner, $secondSupplier, 'PO-OTHER-SUPPLIER', '2026-12-21 09:00:00', 'posted', '90.00', [$firstGood]);
        $this->purchase($owner, $firstSupplier, 'PO-DRAFT', '2026-12-22 09:00:00', 'draft', '500.00', [$firstGood]);
        $this->purchase($owner, $firstSupplier, 'PO-CANCELLED', '2026-12-23 09:00:00', 'cancelled', '700.00', [$firstGood]);

        $this->actingAs($owner)
            ->get(route('purchases.report', ['start_date' => '2026-12-20', 'end_date' => '2026-12-23']))
            ->assertOk()
            ->assertViewHas('summary', fn ($summary) => (int) $summary->purchase_count === 3
                && (float) $summary->total_purchases === 265.75)
            ->assertDontSee('PO-DRAFT')
            ->assertDontSee('PO-CANCELLED');

        $filters = [
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-21',
            'search' => 'PO-POSTED',
            'supplier_id' => $firstSupplier->supplier_id,
            'sort' => 'total_desc',
        ];

        $this->actingAs($owner)
            ->get(route('purchases.report', $filters))
            ->assertOk()
            ->assertViewHas('summary', fn ($summary) => (int) $summary->purchase_count === 2
                && (float) $summary->total_purchases === 175.75)
            ->assertViewHas('reports', fn ($reports) => $reports->total() === 2
                && (int) $reports->first()->goods_count === 2
                && (int) $reports->last()->goods_count === 1)
            ->assertSeeInOrder(['PO-POSTED-A', 'PO-POSTED-B'])
            ->assertSee('Rp 175,75')
            ->assertSee(route('purchases.report-export', $filters))
            ->assertDontSee('PO-DRAFT')
            ->assertDontSee('PO-CANCELLED')
            ->assertDontSee('PO-OTHER-SUPPLIER');

        $csv = $this->get(route('purchases.report-export', $filters))->assertOk();
        $rows = $this->csvRows($csv->streamedContent());

        $this->assertCount(3, $rows);
        $this->assertSame(['PO-POSTED-A', 'PO-POSTED-B'], array_column(array_slice($rows, 1), 0));
        $this->assertSame(['2', '1'], array_column(array_slice($rows, 1), 3));
        $this->assertSame(17575, array_sum(array_map(
            fn ($row) => (int) round((float) $row[4] * 100),
            array_slice($rows, 1)
        )));
    }

    public function test_csv_exports_all_filtered_rows_beyond_the_first_page(): void
    {
        $owner = SysUser::factory()->create(['hak_akses' => 'owner']);
        $supplier = $this->supplier('MANY');
        $goodId = $this->good('MANY');

        for ($index = 1; $index <= 16; $index++) {
            $this->purchase($owner, $supplier, sprintf('PO-MANY-%02d', $index), '2026-12-20 09:00:00', 'posted', '1.25', [$goodId]);
        }

        $filters = ['supplier_id' => $supplier->supplier_id, 'sort' => 'total_asc'];
        $this->actingAs($owner)
            ->get(route('purchases.report', $filters))
            ->assertOk()
            ->assertViewHas('reports', fn ($reports) => $reports->count() === 15 && $reports->total() === 16)
            ->assertViewHas('summary', fn ($summary) => (int) $summary->purchase_count === 16
                && (float) $summary->total_purchases === 20.0)
            ->assertSee('PO-MANY-01')
            ->assertDontSee('PO-MANY-16');

        $this->get(route('purchases.report', [...$filters, 'page' => 2]))
            ->assertOk()
            ->assertSee('PO-MANY-16')
            ->assertDontSee('PO-MANY-01');

        $rows = $this->csvRows($this->get(route('purchases.report-export', $filters))->assertOk()->streamedContent());
        $this->assertCount(17, $rows);
        $this->assertSame('PO-MANY-01', $rows[1][0]);
        $this->assertSame('PO-MANY-16', $rows[16][0]);
        $this->assertSame(2000, array_sum(array_map(
            fn ($row) => (int) round((float) $row[4] * 100),
            array_slice($rows, 1)
        )));
    }

    public function test_empty_report_still_exports_csv_header_and_reversed_dates_are_rejected(): void
    {
        $owner = SysUser::factory()->create(['hak_akses' => 'owner']);
        $this->actingAs($owner)
            ->get(route('purchases.report'))
            ->assertOk()
            ->assertViewHas('summary', fn ($summary) => (int) $summary->purchase_count === 0
                && (float) $summary->total_purchases === 0.0)
            ->assertSee('Belum ada pembelian posted');

        $rows = $this->csvRows($this->get(route('purchases.report-export'))->assertOk()->streamedContent());
        $this->assertCount(1, $rows);
        $this->assertSame('Nomor Pembelian', $rows[0][0]);

        $this->get(route('purchases.report', ['sort' => 'not-a-column']))
            ->assertOk()
            ->assertViewHas('filters', fn ($filters) => $filters['sort'] === 'date_desc');
        $this->get(route('purchases.report-export', ['sort' => 'not-a-column']))->assertOk();

        $dates = ['start_date' => '2026-12-22', 'end_date' => '2026-12-21'];
        $this->get(route('purchases.report', $dates))->assertSessionHasErrors('end_date');
        $this->get(route('purchases.report-export', $dates))->assertSessionHasErrors('end_date');
    }

    public function test_purchase_report_is_owner_only(): void
    {
        $this->get(route('purchases.report'))->assertRedirect('/login');
        $this->get(route('purchases.report-export'))->assertRedirect('/login');

        $this->actingAs(SysUser::factory()->create(['hak_akses' => 'karywan']))
            ->get(route('purchases.report'))->assertForbidden();
        $this->get(route('purchases.report-export'))->assertForbidden();
    }
}
