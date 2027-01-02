<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\GoodsSupplier;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseCheckoutService;
use App\Services\PurchaseService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    private const SORTS = [
        'date_desc' => ['purchase_date', 'desc'],
        'date_asc' => ['purchase_date', 'asc'],
        'total_desc' => ['total_amount', 'desc'],
        'total_asc' => ['total_amount', 'asc'],
    ];

    public function __construct(
        protected PurchaseService $purchaseService
    ) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,supplier_id'],
        ]);
        $selectedSupplier = isset($validated['supplier_id'])
            ? Supplier::findOrFail($validated['supplier_id'])
            : null;
        $sort = $request->query('sort');
        $sort = is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'date_desc';
        [$sortColumn, $sortDirection] = self::SORTS[$sort];

        $purchases = Purchase::with(['supplier', 'user'])
            ->when($selectedSupplier, fn ($query) => $query->where('supplier_id', $selectedSupplier->supplier_id))
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('purchase_id', $sortDirection)
            ->paginate(10)
            ->appends(array_filter([
                'supplier_id' => $selectedSupplier?->supplier_id,
                'sort' => $sort,
            ], fn ($value) => $value !== null));

        return view('purchases.index', compact('purchases', 'selectedSupplier', 'sort'));
    }

    public function create()
    {
        $suppliers = Supplier::where('is_active', true)
            ->orderBy('supplier_name')
            ->get();

        $goodsSuppliers = GoodsSupplier::with([
            'supplier',
            'good.product',
        ])
            ->where('is_active', true)
            ->whereHas('supplier', function ($query) {
                $query->where('is_active', true);
            })
            ->whereHas('good', function ($query) {
                $query->where('is_active', true)
                    ->whereHas('product', function ($q) {
                        $q->where('is_active', true);
                    });
            })
            ->get();

        $paymentAccounts = Account::query()->with('balance')->where('is_active', true)
            ->whereHas('balance')->orderBy('account_name')->get();

        return view(
            'purchases.create',
            compact('suppliers', 'goodsSuppliers', 'paymentAccounts')
        );
    }

    public function store(Request $request, PurchaseCheckoutService $checkoutService)
    {
        $purchases = $checkoutService->confirm($request->all(), (int) Auth::id());

        return redirect()
            ->route('purchases.group', $purchases->first()->purchase_group_number)
            ->with('success', 'Pembelian selesai. Barang diterima dan pembayaran sudah dicatat.');
    }

    public function group(string $groupNumber)
    {
        $purchases = Purchase::query()->where('purchase_group_number', $groupNumber)
            ->orderBy('supplier_id')->get();
        abort_if($purchases->isEmpty(), 404);

        return view('purchases.group', compact('purchases', 'groupNumber'));
    }

    public function po(Purchase $purchase)
    {
        return $this->document($purchase, 'po');
    }

    public function receipt(Purchase $purchase)
    {
        abort_unless($purchase->status === 'posted' && $purchase->transaction_id !== null, 404);

        return $this->document($purchase, 'receipt');
    }

    private function document(Purchase $purchase, string $documentType)
    {
        $purchase->load('details', 'transaction');
        abort_if($purchase->document_snapshotted_at === null || $purchase->store_name_snapshot === null ||
            $purchase->details->contains(fn ($detail) => $detail->item_name_snapshot === null), 409, 'Snapshot dokumen pembelian belum lengkap.');

        return view('purchases.document', compact('purchase', 'documentType'));
    }

    public function show(Purchase $purchase)
    {
        $purchase->load([
            'supplier',
            'user',
            'paymentAccount.balance',
            'transaction',
            'details.good.product',
            'details.goodsSupplier',
            'details.purchaseMovement.productMovement',
        ]);

        $paymentAccounts = Account::query()
            ->with('balance')
            ->where('is_active', true)
            ->whereHas('balance')
            ->orderBy('account_name')
            ->get();

        return view('purchases.show', compact('purchase', 'paymentAccounts'));
    }

    public function submit(Request $request, Purchase $purchase)
    {
        $validated = $request->validate([
            'payment_account_id' => [
                'required',
                'integer',
                Rule::exists('account', 'account_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
        ]);

        $this->purchaseService->submit(
            $purchase,
            (int) $validated['payment_account_id']
        );

        return redirect()
            ->route('purchases.show', $purchase->purchase_id)
            ->with('success', 'Pembelian berhasil diajukan dan diposting.');
    }

    public function cancel(Purchase $purchase)
    {
        $this->purchaseService->cancel($purchase);

        return redirect()
            ->route('purchases.index')
            ->with('success', 'Pembelian berhasil dibatalkan.');
    }
}
