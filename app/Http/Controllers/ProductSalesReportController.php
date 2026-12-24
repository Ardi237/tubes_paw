<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductSalesReportRequest;
use App\Services\Reports\ProductSalesReportService;
use Illuminate\View\View;

class ProductSalesReportController extends Controller
{
    public function index(ProductSalesReportRequest $request, ProductSalesReportService $reportService): View
    {
        $filters = $request->filters();
        $filters['sort'] = $reportService->normalizeSort($request->query('sort'));
        $products = $reportService->query($filters)->paginate(15)->appends(array_filter($filters, fn ($value) => $value !== null));

        return view('inventory.product-sales-report', compact('filters', 'products'));
    }
}
