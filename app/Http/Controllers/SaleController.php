<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\StoreTitipOrderRequest;
use App\Http\Requests\UpdateSaleRequest;
use App\Models\Account;
use App\Models\Good;
use App\Models\Sale;
use App\Models\ServiceVariant;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    public function titipIndex(Request $request): View
    {
        $validated = $request->validate([
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
        ]);
        $phone = trim($validated['whatsapp_number'] ?? '');
        $normalizedPhone = $phone !== '' ? $this->saleService->normalizeWhatsapp($phone) : null;

        $orders = Sale::query()
            ->where('order_mode', Sale::ORDER_MODE_TITIP)
            ->when($normalizedPhone, fn ($query) => $query->where('whatsapp_number', $normalizedPhone))
            ->with(['details', 'payment'])
            ->orderByDesc('sales_date')
            ->orderByDesc('sales_id')
            ->paginate(10)
            ->withQueryString();

        return view('sales.titip-index', compact('orders', 'phone'));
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

    public function storeTitip(StoreTitipOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $sale = $this->saleService->acceptTitipOrder(
            $validated,
            (int) Auth::id()
        );

        $redirect = redirect()->route('sales.show', $sale);
        if (($validated['payment_timing'] ?? null) === 'now') {
            $redirect = redirect()->to(route('sales.show', $sale).'#payment');
        }

        return $redirect->with('success', 'Pesanan titip berhasil disimpan. Pembayaran dapat dilakukan sekarang atau saat pengambilan.');
    }

    public function show(Sale $sale): View
    {
        $sale->load([
            'user',
            'cancelledBy',
            'paymentAccount',
            'payment',
            'transaction',
            'details.saleGood.good.product',
            'details.saleService.serviceVariant.service.product',
        ]);

        $paymentAccounts = Account::query()
            ->with('accountType')
            ->where('is_active', true)
            ->whereHas('balance')
            ->whereHas('accountType', fn ($query) => $query->where('is_active', true))
            ->when($sale->order_mode === Sale::ORDER_MODE_TITIP, function ($query): void {
                $query->whereHas('accountType', fn ($type) => $type->whereIn('account_type_code', ['CASH', 'QRIS']));
            })
            ->when(Auth::user()->hak_akses === 'karywan', function ($query): void {
                $query->whereHas('accountType', fn ($type) => $type->where('account_type_code', '!=', 'CASH'));
            })
            ->orderBy('account_name')
            ->get();

        $hasCashAccount = Account::query()
            ->where('account_name', 'Kas Utama')
            ->where('is_active', true)
            ->whereHas('balance')
            ->whereHas('accountType', fn ($query) => $query->where('account_type_code', 'CASH')->where('is_active', true))
            ->exists();

        return view('sales.show', compact('sale', 'paymentAccounts', 'hasCashAccount'));
    }

    public function edit(Sale $sale): View
    {
        abort_if(
            $sale->status !== Sale::STATUS_DRAFT || $sale->accepted_at !== null,
            409,
            'Pesanan titip yang telah diterima tidak dapat diubah.'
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

    public function cancel(Request $request, Sale $sale): RedirectResponse
    {
        if ($sale->order_mode === Sale::ORDER_MODE_TITIP && $sale->accepted_at !== null) {
            $validated = $request->validate([
                'cancellation_reason' => ['required', 'string', 'max:500'],
            ]);
            $this->saleService->cancelAcceptedTitipOrder(
                $sale,
                (int) Auth::id(),
                $validated['cancellation_reason']
            );
        } else {
            $this->saleService->cancelDraft($sale);
        }

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'Penjualan atau pesanan berhasil dibatalkan.');
    }

    public function submit(Request $request, Sale $sale): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['cash', 'non_cash'])],
            'cash_received' => [Rule::requiredIf($request->input('payment_method') === 'cash'), 'nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'payment_confirmed' => $request->input('payment_method') === 'non_cash' ? ['accepted'] : ['nullable'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payment_account_id' => ['nullable', 'integer'],
        ]);

        $method = $validated['payment_method'];
        if ($request->user()->hak_akses === 'karywan' && $method === 'cash') {
            $paymentAccountId = Account::query()
                ->where('account_name', 'Kas Utama')
                ->where('is_active', true)
                ->whereHas('balance')
                ->whereHas('accountType', fn ($query) => $query->where('account_type_code', 'CASH')->where('is_active', true))
                ->value('account_id');

            if ($paymentAccountId === null) {
                throw ValidationException::withMessages([
                    'payment_account_id' => 'Akun Kas Utama tidak tersedia. Hubungi owner.',
                ]);
            }
        } else {
            $paymentAccountId = (int) ($validated['payment_account_id'] ?? 0);
            $account = Account::query()
                ->with('accountType')
                ->whereKey($paymentAccountId)
                ->where('is_active', true)
                ->whereHas('balance')
                ->whereHas('accountType', fn ($query) => $query->where('is_active', true))
                ->first();

            $isCashAccount = $account?->accountType?->account_type_code === 'CASH';
            if (! $account || ($method === 'cash') !== $isCashAccount) {
                throw ValidationException::withMessages([
                    'payment_account_id' => 'Pilih akun penerimaan yang sesuai dengan metode pembayaran.',
                ]);
            }
            if ($sale->order_mode === Sale::ORDER_MODE_TITIP && $method === 'non_cash'
                && $account->accountType->account_type_code !== 'QRIS') {
                throw ValidationException::withMessages([
                    'payment_account_id' => 'Pilih akun QRIS untuk pesanan titip.',
                ]);
            }
        }

        $this->saleService->submit(
            $sale,
            (int) $paymentAccountId,
            $validated
        );

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'Pembayaran dikonfirmasi dan penjualan berhasil diposting.');
    }

    public function invoice(Sale $sale): View
    {
        $isAcceptedTitip = $sale->order_mode === Sale::ORDER_MODE_TITIP
            && $sale->accepted_at !== null;
        abort_if(
            $sale->status !== Sale::STATUS_POSTED
                && ! ($isAcceptedTitip && in_array($sale->status, [Sale::STATUS_DRAFT, Sale::STATUS_CANCELLED], true)),
            409,
            'Invoice belum tersedia untuk penjualan ini.'
        );

        $sale->load([
            'user',
            'paymentAccount',
            'payment',
            'transaction',
            'details.saleGood.good.product',
            'details.saleService.serviceVariant.service.product',
        ]);

        return view('sales.invoice', compact('sale'));
    }

    public function receipt(Sale $sale): View
    {
        abort_if(
            $sale->status !== Sale::STATUS_POSTED || ! $sale->payment?->confirmed_at,
            409,
            'Struk hanya tersedia setelah pembayaran dikonfirmasi.'
        );

        $sale->load([
            'user',
            'payment',
            'transaction',
            'details.saleGood.good.product',
            'details.saleService.serviceVariant.service.product',
        ]);

        return view('sales.receipt', compact('sale'));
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
