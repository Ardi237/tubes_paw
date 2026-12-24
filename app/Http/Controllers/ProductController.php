<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(
        protected ProductService $productService
    ) {}

    public function index(Request $request)
    {
        $products = Product::with([
            'goods',
            'service.serviceVariants',
        ])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('product_name', 'like', "%{$search}%")
                        ->orWhere('product_code', 'like', "%{$search}%");
                });
            })
            ->when($request->type, function ($query, $type) {
                $query->where('product_type', $type);
            })
            ->orderBy('product_name')
            ->paginate(10)
            ->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create()
    {
        return view('products.create');
    }

    public function show(Product $product)
    {
        $product->load([
            'goods.goodsSuppliers.supplier',
            'service.serviceVariants',
        ]);

        return view('products.show', compact('product'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_code' => 'required|string|max:20|unique:product,product_code',
            'product_name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'selling_price' => 'required|numeric|decimal:0,2|min:0',
            'product_type' => 'required|in:goods,service',
            'minimum_stock' => 'required_if:product_type,goods|nullable|integer|min:0',
            'unit_name' => 'required_if:product_type,service|nullable|string|max:30',
            'is_active' => 'sometimes|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $this->productService->create($data);

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        $product->load(['goods', 'service.serviceVariants']);

        return view('products.edit', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'product_code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('product', 'product_code')
                    ->ignore($product->product_id, 'product_id'),
            ],
            'product_name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'selling_price' => 'required|numeric|decimal:0,2|min:0',
            'minimum_stock' => [
                Rule::requiredIf($product->product_type === 'goods'),
                'nullable',
                'integer',
                'min:0',
            ],
            'unit_name' => [
                Rule::requiredIf($product->product_type === 'service'),
                'nullable',
                'string',
                'max:30',
            ],
            'is_active' => 'sometimes|boolean',
        ]);

        // Pertahankan tipe produk yang sudah tersimpan.
        $data['is_active'] = $request->boolean('is_active');

        $this->productService->update($product, $data);

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $this->productService->deactivate($product);

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil dinonaktifkan.');
    }
}
