<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryReportController extends Controller
{
    public function dashboard(Request $request)
    {
        [$start, $end] = $this->dateRange($request);

        $sales = DB::table('sales_detail')
            ->join('sales', 'sales.sales_id', '=', 'sales_detail.sales_id')
            ->where('sales.status', 'posted')
            ->whereDate('sales.sales_date', '>=', $start)
            ->whereDate('sales.sales_date', '<=', $end)
            ->selectRaw('COALESCE(SUM(sales_detail.subtotal), 0) as total_sales')
            ->first();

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

        $finance = DB::table('transaction_details')
            ->join('transactions', 'transactions.transaction_id', '=', 'transaction_details.transaction_id')
            ->whereDate('transactions.transaction_date', '>=', $start)
            ->whereDate('transactions.transaction_date', '<=', $end)
            ->selectRaw('COALESCE(SUM(money_in), 0) as total_money_in, COALESCE(SUM(money_out), 0) as total_money_out')
            ->first();

        return view('inventory.dashboard', compact(
            'start', 'end', 'sales', 'stock', 'finance', 'lowStockCount'
        ));
    }

    public function stockCard()
    {
        $movements = DB::table('product_movements')
            ->join('goods', 'goods.goods_id', '=', 'product_movements.goods_id')
            ->leftJoin('product', 'product.product_id', '=', 'goods.product_id')
            ->select('product_movements.*', 'product.product_name')
            ->orderByDesc('product_movements.created_at')
            ->orderByDesc('product_movements.product_movement_id')
            ->paginate(10);

        return view('inventory.stock-card', compact('movements'));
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

    public function salesReport(Request $request)
    {
        [$start, $end] = $this->dateRange($request);

        $reports = $this->salesQuery($start, $end)->paginate(10)->withQueryString();

        return view('inventory.sales-report', compact('reports', 'start', 'end'));
    }

    public function exportSales(Request $request)
    {
        [$start, $end] = $this->dateRange($request);

        return response()->streamDownload(function () use ($start, $end) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Nomor Penjualan', 'Tanggal', 'Jumlah Item', 'Total Penjualan']);

            foreach ($this->salesQuery($start, $end)->cursor() as $row) {
                fputcsv($file, [$row->sales_number, $row->sales_date, $row->total_items, $row->total_sales]);
            }

            fclose($file);
        }, "laporan-penjualan-$start-sd-$end.csv", ['Content-Type' => 'text/csv']);
    }

    private function dateRange(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        return [
            $validated['start_date'] ?? now()->startOfMonth()->toDateString(),
            $validated['end_date'] ?? now()->toDateString(),
        ];
    }

    private function salesQuery(string $start, string $end)
    {
        return DB::table('sales')
            ->leftJoin('sales_detail', 'sales_detail.sales_id', '=', 'sales.sales_id')
            ->where('sales.status', 'posted')
            ->whereDate('sales.sales_date', '>=', $start)
            ->whereDate('sales.sales_date', '<=', $end)
            ->select('sales.sales_id', 'sales.sales_number', 'sales.sales_date')
            ->selectRaw('COALESCE(SUM(sales_detail.quantity), 0) as total_items')
            ->selectRaw('COALESCE(SUM(sales_detail.subtotal), 0) as total_sales')
            ->groupBy('sales.sales_id', 'sales.sales_number', 'sales.sales_date')
            ->orderByDesc('sales.sales_date');
    }
}
