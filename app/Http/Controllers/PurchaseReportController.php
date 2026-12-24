<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseReportFilterRequest;
use App\Models\Supplier;
use App\Services\Reports\PurchaseReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseReportController extends Controller
{
    public function index(PurchaseReportFilterRequest $request, PurchaseReportService $reportService): View
    {
        $filters = $request->filters();
        $filters['sort'] = $reportService->normalizeSort($request->query('sort'));
        $suppliers = Supplier::query()->orderBy('supplier_name')->get(['supplier_id', 'supplier_name']);
        $reports = $reportService->query($filters)->paginate(15)->appends(array_filter($filters, fn ($value) => $value !== null));
        $summary = $reportService->summary($filters);

        return view('purchases.report', compact('filters', 'suppliers', 'reports', 'summary'));
    }

    public function export(PurchaseReportFilterRequest $request, PurchaseReportService $reportService): StreamedResponse
    {
        $filters = $request->filters();
        $filters['sort'] = $reportService->normalizeSort($request->query('sort'));

        return response()->streamDownload(function () use ($filters, $reportService): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Nomor Pembelian', 'Tanggal', 'Supplier', 'Jumlah Jenis Barang', 'Total Pembelian']);

            foreach ($reportService->query($filters)->cursor() as $row) {
                fputcsv($file, [
                    $row->purchase_number,
                    $row->purchase_date,
                    $row->supplier_name,
                    $row->goods_count,
                    number_format((float) $row->total_amount, 2, '.', ''),
                ]);
            }

            fclose($file);
        }, "laporan-pembelian-{$filters['start_date']}-sd-{$filters['end_date']}.csv", ['Content-Type' => 'text/csv']);
    }
}
