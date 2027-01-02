<?php

namespace App\Http\Controllers;

use App\Models\Good;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    private const SORTS = [
        'name_asc' => ['product_name', 'asc'],
        'name_desc' => ['product_name', 'desc'],
        'price_desc' => ['selling_price', 'desc'],
        'price_asc' => ['selling_price', 'asc'],
    ];

    public function __construct(
        protected ProductService $productService
    ) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(['goods', 'service'])],
        ]);
        $search = trim((string) ($validated['search'] ?? ''));
        $type = $validated['type'] ?? null;
        $sort = $request->query('sort');
        $sort = is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'name_asc';
        [$sortColumn, $sortDirection] = self::SORTS[$sort];

        $products = Product::with([
            'goods',
            'service.serviceVariants',
        ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('product_name', 'like', "%{$search}%")
                        ->orWhere('product_code', 'like', "%{$search}%");
                });
            })
            ->when($type, function ($query, $type) {
                $query->where('product_type', $type);
            })
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('product_id')
            ->paginate(10)
            ->appends(array_filter([
                'search' => $search,
                'type' => $type,
                'sort' => $sort,
            ], fn ($value) => is_string($value) && $value !== ''));

        return view('products.index', compact('products', 'sort', 'search', 'type'));
    }

    public function create()
    {
        $availableGoods = Good::query()
            ->with('goodsSuppliers.supplier')
            ->whereNull('product_id')
            ->where('is_active', true)
            ->orderBy('goods_id')
            ->get();

        return view('products.create', compact('availableGoods'));
    }

    public function suggestions(Request $request)
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'type' => ['nullable', Rule::in(['goods', 'service'])],
        ]);
        $terms = collect(preg_split('/\s+/u', trim($data['q'])))
            ->filter(fn ($term) => mb_strlen($term) >= 2)->take(5);

        if ($terms->isEmpty()) {
            return response()->json([]);
        }

        $products = Product::query()
            ->when($data['type'] ?? null, fn ($query, $type) => $query->where('product_type', $type))
            ->where(function ($query) use ($terms, $data) {
                $query->where('product_code', trim($data['q']));

                foreach ($terms as $term) {
                    $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term));
                    $query->orWhereRaw("LOWER(product_name) LIKE ? ESCAPE '!'", ['%'.$term.'%']);
                }
            })
            ->orderBy('product_name')
            ->limit(6)
            ->get(['product_id', 'product_code', 'product_name', 'product_type', 'is_active']);

        return response()->json($products->map(fn (Product $product) => [
            'code' => $product->product_code,
            'name' => $product->product_name,
            'type' => $product->product_type,
            'active' => $product->is_active,
            'url' => route('products.show', $product),
        ]));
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
            'goods_id' => [
                'nullable',
                'prohibited_unless:product_type,goods',
                'integer',
                Rule::exists('goods', 'goods_id')->where(fn ($query) => $query
                    ->whereNull('product_id')->where('is_active', true)),
            ],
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
            'product_type' => ['sometimes', Rule::in([$product->product_type])],
            'goods_id' => ['prohibited'],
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
