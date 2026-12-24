<?php

namespace App\Http\Controllers;

use App\Models\Good;
use App\Models\GoodsSupplier;
use App\Models\Supplier;
use App\Services\SupplierService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    private const SORTS = [
        'name_asc' => ['supplier_name', 'asc'],
        'name_desc' => ['supplier_name', 'desc'],
    ];

    public function __construct(
        protected SupplierService $supplierService
    ) {}

    public function index(Request $request)
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim((string) ($validated['search'] ?? ''));
        $sort = $request->query('sort');
        $sort = is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'name_asc';
        [$sortColumn, $sortDirection] = self::SORTS[$sort];

        $suppliers = Supplier::with('goodsSuppliers.good.product')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('supplier_name', 'like', "%{$search}%")
                        ->orWhere('supplier_code', 'like', "%{$search}%");
                });
            })
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('supplier_id')
            ->paginate(10)
            ->appends(array_filter([
                'search' => $search,
                'sort' => $sort,
            ], fn ($value) => is_string($value) && $value !== ''));

        return view('suppliers.index', compact('suppliers', 'sort', 'search'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function show(Supplier $supplier)
    {
        $supplier->load('goodsSuppliers.good.product');
        $recentPurchases = $supplier->purchases()
            ->orderByDesc('purchase_date')
            ->orderByDesc('purchase_id')
            ->limit(5)
            ->get();

        return view('suppliers.show', compact('supplier', 'recentPurchases'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_code' => 'required|string|max:30|unique:suppliers,supplier_code',
            'supplier_name' => 'required|string|max:100',
            'contact_person' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $this->supplierService->create($data);

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function edit(Supplier $supplier)
    {
        $supplier->load('goodsSuppliers.good.product');

        $goods = Good::with('product')
            ->where('is_active', true)
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })
            ->get();

        return view('suppliers.edit', compact('supplier', 'goods'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $request->validate([
            'supplier_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('suppliers', 'supplier_code')
                    ->ignore($supplier->supplier_id, 'supplier_id'),
            ],
            'supplier_name' => 'required|string|max:100',
            'contact_person' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $this->supplierService->update($supplier, $data);

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        $this->supplierService->deactivate($supplier);

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier berhasil dinonaktifkan.');
    }

    public function storeGood(Request $request, Supplier $supplier)
    {
        $data = $request->validate([
            'goods_id' => 'required|integer|exists:goods,goods_id',
            'supplier_product_code' => 'nullable|string|max:50',
            'supplier_product_name' => 'nullable|string|max:150',
            'conversion_quantity' => 'required|integer|min:1',
            'purchase_price' => 'required|numeric|min:0',
            'minimum_order_quantity' => 'required|integer|min:1',
        ]);

        $this->supplierService->addGood($supplier, $data);

        return back()->with('success', 'Barang supplier berhasil disimpan.');
    }

    public function destroyGood(
        Supplier $supplier,
        GoodsSupplier $goodsSupplier
    ) {
        abort_unless(
            (int) $goodsSupplier->supplier_id === (int) $supplier->supplier_id,
            404
        );

        $this->supplierService->deactivateGood($goodsSupplier);

        return back()->with('success', 'Barang berhasil dilepaskan dari supplier.');
    }
}
