<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchasePriceHistoryRequest;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\Reports\PurchasePriceHistoryService;
use Illuminate\View\View;

class PurchasePriceHistoryController extends Controller
{
    public function index(
        PurchasePriceHistoryRequest $request,
        PurchasePriceHistoryService $historyService
    ): View {
        $filters = $request->filters();
        $filters['sort'] = $historyService->normalizeSort($request->query('sort'));
        $products = Product::query()
            ->where('product_type', 'goods')
            ->whereHas('goods')
            ->orderBy('product_name')
            ->get(['product_id', 'product_code', 'product_name']);
        $suppliers = Supplier::query()
            ->orderBy('supplier_name')
            ->get(['supplier_id', 'supplier_name']);
        $history = $historyService->query($filters)
            ->paginate(15)
            ->appends(array_filter($filters, fn ($value) => $value !== null));

        return view('products.purchase-history', compact('filters', 'products', 'suppliers', 'history'));
    }
}
