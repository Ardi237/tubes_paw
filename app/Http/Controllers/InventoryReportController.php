<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Services\Reports\FinanceReportService;
use App\Services\Reports\SalesReportService;
use App\Services\Reports\StockReportService;
use Illuminate\Support\Facades\DB;

class InventoryReportController extends Controller
{
    public function __construct(
        protected SalesReportService $salesReportService,
        protected StockReportService $stockReportService,
        protected FinanceReportService $financeReportService
    ) {}

    public function dashboard(ReportFilterRequest $request)
    {
        $filters = $request->filters();
        $isOwner = $request->user()->hak_akses === 'owner';
        $sales = $isOwner ? $this->salesReportService->summary($filters) : null;

        $stock = DB::table('goods')
            ->join('product', 'product.product_id', '=', 'goods.product_id')
            ->where('goods.is_active', true)
            ->where('product.is_active', true)
            ->selectRaw('COALESCE(SUM(stock_quantity), 0) as total_stock, COUNT(*) as total_products')
            ->first();

        $lowStockCount = DB::table('goods')
            ->join('product', 'product.product_id', '=', 'goods.product_id')
            ->where('goods.is_active', true)
            ->where('product.is_active', true)
            ->whereColumn('goods.stock_quantity', '<=', 'goods.minimum_stock')
            ->count();

        $finance = $isOwner
            ? $this->financeReportService->summary($filters)
            : null;

        return view('inventory.dashboard', compact(
            'filters', 'sales', 'stock', 'finance', 'lowStockCount'
        ));
    }

    public function stockCard(ReportFilterRequest $request)
    {
        $filters = $request->filters();
        $movements = $this->stockReportService
            ->query($filters)
            ->paginate(10)
            ->withQueryString();

        return view('inventory.stock-card', compact('movements', 'filters'));
    }

    public function lowStock()
    {
        $goods = DB::table('goods')
            ->join('product', 'product.product_id', '=', 'goods.product_id')
            ->where('goods.is_active', true)
            ->where('product.is_active', true)
            ->whereColumn('goods.stock_quantity', '<=', 'goods.minimum_stock')
            ->select('goods.*', 'product.product_code', 'product.product_name')
            ->orderBy('goods.stock_quantity')
            ->paginate(10);

        return view('inventory.low-stock', compact('goods'));
    }

    public function salesReport(ReportFilterRequest $request)
    {
        $filters = $request->filters();
        $reports = $this->salesReportService->query($filters)->paginate(10)->withQueryString();
        $summary = $this->salesReportService->summary($filters);

        return view('inventory.sales-report', compact('reports', 'summary', 'filters'));
    }

    public function exportSales(ReportFilterRequest $request)
    {
        $filters = $request->filters();

        return response()->streamDownload(function () use ($filters) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Nomor Penjualan', 'Tanggal', 'Petugas', 'Jumlah Item', 'Total Penjualan']);

            foreach ($this->salesReportService->query($filters)->cursor() as $row) {
                fputcsv($file, [
                    $row->sales_number,
                    $row->sales_date,
                    $row->username,
                    $row->total_items,
                    number_format((float) $row->total_amount, 2, '.', ''),
                ]);
            }

            fclose($file);
        }, "laporan-penjualan-{$filters['start_date']}-sd-{$filters['end_date']}.csv", ['Content-Type' => 'text/csv']);
    }

    public function exportStock(ReportFilterRequest $request)
    {
        $filters = $request->filters();

        return response()->streamDownload(function () use ($filters) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Waktu', 'Kode', 'Barang', 'Sumber', 'Referensi', 'Stok Sebelum', 'Masuk', 'Keluar', 'Stok Sesudah']);

            foreach ($this->stockReportService->query($filters)->cursor() as $row) {
                fputcsv($file, [
                    $row->created_at,
                    $row->product_code,
                    $row->product_name,
                    $row->source_type,
                    $row->sales_number ?? $row->purchase_number ?? '-',
                    $row->stock_before,
                    $row->stock_in,
                    $row->stock_out,
                    $row->stock_after,
                ]);
            }

            fclose($file);
        }, "kartu-stok-{$filters['start_date']}-sd-{$filters['end_date']}.csv", ['Content-Type' => 'text/csv']);
    }
}
