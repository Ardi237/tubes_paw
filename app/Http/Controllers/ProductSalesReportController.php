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
        $products = $reportService->query($filters)->paginate(15)->withQueryString();

        return view('inventory.product-sales-report', compact('filters', 'products'));
    }
}
