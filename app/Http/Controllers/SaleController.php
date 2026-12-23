<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\UpdateSaleRequest;
use App\Models\Account;
use App\Models\Good;
use App\Models\Sale;
use App\Models\ServiceVariant;
use App\Services\SaleService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(
        protected SaleService $saleService
    ) {}

    public function index(): View
    {
        $sales = Sale::query()
            ->with('user')
            ->withCount('details')
            ->orderByDesc('sales_date')
            ->paginate(10);

        return view('sales.index', compact('sales'));
    }

    public function create(): View
    {
        return view('sales.create', $this->catalogData());
    }

    public function store(StoreSaleRequest $request): RedirectResponse
    {
        $sale = $this->saleService->createDraft(
            $request->validated(),
            (int) Auth::id()
        );

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'Draft penjualan berhasil disimpan.');
    }

    public function show(Sale $sale): View
    {
        $sale->load([
            'user',
            'paymentAccount',
            'transaction',
            'details.saleGood.good.product',
            'details.saleService.serviceVariant.service.product',
        ]);

        $paymentAccounts = Account::query()
            ->where('is_active', true)
            ->whereHas('balance')
            ->orderBy('account_name')
            ->get();

        return view('sales.show', compact('sale', 'paymentAccounts'));
    }

    public function edit(Sale $sale): View
    {
        abort_if(
            $sale->status !== Sale::STATUS_DRAFT,
            409,
            'Hanya penjualan draft yang dapat diubah.'
        );

        $sale->load([
            'details.saleGood.good.product',
            'details.saleService.serviceVariant.service.product',
        ]);

        return view('sales.edit', [
            'sale' => $sale,
            ...$this->catalogData(),
        ]);
    }

    public function update(UpdateSaleRequest $request, Sale $sale): RedirectResponse
    {
        $sale = $this->saleService->updateDraft($sale, $request->validated());

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'Draft penjualan berhasil diperbarui.');
    }

    public function cancel(Sale $sale): RedirectResponse
    {
        $this->saleService->cancelDraft($sale);

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'Draft penjualan berhasil dibatalkan.');
    }

    public function submit(Request $request, Sale $sale): RedirectResponse
    {
        $validated = $request->validate([
            'payment_account_id' => [
                'required',
                'integer',
                Rule::exists('account', 'account_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
        ]);

        $this->saleService->submit(
            $sale,
            (int) $validated['payment_account_id']
        );

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'Penjualan berhasil diajukan dan diposting.');
    }

    public function invoice(Sale $sale): View
    {
        abort_if(
            $sale->status !== Sale::STATUS_POSTED,
            409,
            'Invoice hanya tersedia untuk penjualan yang sudah diposting.'
        );

        $sale->load([
            'user',
            'paymentAccount',
            'transaction',
            'details.saleGood.good.product',
            'details.saleService.serviceVariant.service.product',
        ]);

        return view('sales.invoice', compact('sale'));
    }

    private function catalogData(): array
    {
        $goods = Good::query()
            ->with('product')
            ->where('is_active', true)
            ->whereHas('product', function ($query): void {
                $query->where('product_type', 'goods')
                    ->where('is_active', true);
            })
            ->get()
            ->sortBy(fn (Good $good) => $good->product->product_name)
            ->values();

        $serviceVariants = ServiceVariant::query()
            ->with('service.product')
            ->where('is_active', true)
            ->whereHas('service', function ($query): void {
                $query->where('is_active', true)
                    ->whereHas('product', function ($productQuery): void {
                        $productQuery->where('product_type', 'service')
                            ->where('is_active', true);
                    });
            })
            ->get()
            ->sortBy(fn (ServiceVariant $variant) => $variant->service->product->product_name.' '.$variant->variant_name)
            ->values();

        return compact('goods', 'serviceVariants');
    }
}
