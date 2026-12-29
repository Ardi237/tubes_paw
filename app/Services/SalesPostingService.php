<?php

namespace App\Services;

use App\Models\Good;
use App\Models\ProductMovement;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SaleGood;
use App\Models\SaleMovement;
use App\Models\SaleService as SaleServiceItem;
use App\Models\ServiceVariant;
use App\Models\StoreProfile;
use App\Models\TransactionCategory;
use App\Models\TransactionType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SalesPostingService
{
    private const SALE_CATEGORY_CODE = 'SALE';

    private const TRANSACTION_TYPE_CODE = 'IN';

    public function __construct(
        protected FinancePostingService $financePostingService
    ) {}

    public function post(Sale $sale): Sale
    {
        return DB::transaction(function () use ($sale): Sale {
            $lockedSale = Sale::query()
                ->whereKey($sale->sales_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSale->status === Sale::STATUS_POSTED && $lockedSale->transaction_id !== null) {
                return $this->freshPostedSale($lockedSale);
            }

            if ($lockedSale->status !== Sale::STATUS_SUBMITTED || $lockedSale->transaction_id !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Penjualan tidak dapat diposting atau sudah pernah diposting.',
                ]);
            }

            if ($lockedSale->payment_account_id === null) {
                throw ValidationException::withMessages([
                    'payment_account_id' => 'Pilih akun penerimaan sebelum mengajukan penjualan.',
                ]);
            }

            $payment = $lockedSale->payment()->lockForUpdate()->first();
            if (! $payment || $payment->confirmed_at === null
                || $this->toCents($payment->paid_amount) !== $this->toCents($lockedSale->total_amount)) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran belum dikonfirmasi atau jumlahnya tidak sesuai.',
                ]);
            }

            [$transactionType, $transactionCategory] = $this->financeMaster();
            $details = SaleDetail::query()
                ->where('sales_id', $lockedSale->sales_id)
                ->orderBy('sales_detail_id')
                ->lockForUpdate()
                ->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'details' => 'Penjualan harus memiliki setidaknya satu detail.',
                ]);
            }

            $detailIds = $details->pluck('sales_detail_id');
            $saleGoods = SaleGood::query()
                ->whereIn('sales_detail_id', $detailIds)
                ->orderBy('goods_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('sales_detail_id');
            $saleServices = SaleServiceItem::query()
                ->whereIn('sales_detail_id', $detailIds)
                ->orderBy('service_variant_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('sales_detail_id');

            $goods = Good::query()
                ->with('product')
                ->whereIn('goods_id', $saleGoods->pluck('goods_id')->unique()->sort()->values())
                ->orderBy('goods_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('goods_id');
            $variants = ServiceVariant::query()
                ->with('service.product')
                ->whereIn(
                    'service_variant_id',
                    $saleServices->pluck('service_variant_id')->unique()->sort()->values()
                )
                ->orderBy('service_variant_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('service_variant_id');

            $calculatedTotalCents = 0;

            foreach ($details as $index => $detail) {
                $saleGood = $saleGoods->get($detail->sales_detail_id);
                $saleService = $saleServices->get($detail->sales_detail_id);

                if (($saleGood !== null) === ($saleService !== null)) {
                    throw ValidationException::withMessages([
                        "details.$index.item" => 'Detail harus berisi tepat satu barang atau jasa.',
                    ]);
                }

                $subtotalCents = $this->validatedSubtotalCents($detail, $index);

                if ($saleGood !== null) {
                    if ($lockedSale->order_mode === Sale::ORDER_MODE_TITIP) {
                        throw ValidationException::withMessages([
                            "details.$index.item" => 'Pesanan titip hanya dapat berisi jasa.',
                        ]);
                    }
                    $good = $goods->get($saleGood->goods_id);
                    $this->postStockMovement($detail, $saleGood, $good, $index);
                } else {
                    $variant = $variants->get($saleService->service_variant_id);
                    $this->validateServiceVariant(
                        $variant,
                        $index,
                        $lockedSale->order_mode === Sale::ORDER_MODE_TITIP && $lockedSale->accepted_at !== null
                    );
                }

                $calculatedTotalCents += $subtotalCents;
            }

            if ($calculatedTotalCents < 1 || $calculatedTotalCents !== $this->toCents($lockedSale->total_amount)) {
                throw ValidationException::withMessages([
                    'total_amount' => 'Total penjualan tidak sesuai dengan rincian.',
                ]);
            }

            $transaction = $this->financePostingService->post([
                'transaction_number' => 'TRX-SAL-'.Str::upper((string) Str::ulid()),
                'transaction_type_id' => $transactionType->transaction_type_id,
                'transaction_categories_id' => $transactionCategory->transaction_categories_id,
                'created_by_user_id' => $lockedSale->user_id,
                'source_type' => 'sale',
                'transaction_date' => $lockedSale->order_mode === Sale::ORDER_MODE_TITIP
                    ? $payment->confirmed_at
                    : $lockedSale->sales_date,
                'description' => 'Penjualan '.$lockedSale->sales_number,
            ], [[
                'account_id' => $lockedSale->payment_account_id,
                'money_in' => $this->fromCents($calculatedTotalCents),
                'description' => 'Penerimaan '.$lockedSale->sales_number,
            ]]);

            $store = StoreProfile::query()->where('store_key', StoreProfile::MAIN_STORE_KEY)->first();
            $issuedAt = now();
            $lockedSale->update([
                'transaction_id' => $transaction->transaction_id,
                'status' => Sale::STATUS_POSTED,
                'posted_at' => $issuedAt,
                'store_profile_id' => $lockedSale->store_profile_id ?? $store?->store_profile_id,
                'store_name_snapshot' => $lockedSale->store_name_snapshot ?? $store?->name ?? StoreProfile::DEFAULT_NAME,
                'store_address_snapshot' => $lockedSale->store_address_snapshot ?? $store?->address ?? StoreProfile::DEFAULT_ADDRESS,
                'invoice_number' => $lockedSale->invoice_number ?? 'INV-'.str_pad((string) $lockedSale->sales_id, 8, '0', STR_PAD_LEFT),
                'invoice_issued_at' => $lockedSale->invoice_issued_at ?? $issuedAt,
                'receipt_number' => 'STR-'.str_pad((string) $lockedSale->sales_id, 8, '0', STR_PAD_LEFT),
                'receipt_issued_at' => $payment->confirmed_at,
            ]);

            return $this->freshPostedSale($lockedSale);
        }, 3);
    }

    private function financeMaster(): array
    {
        $transactionType = TransactionType::query()
            ->where('transaction_type_code', self::TRANSACTION_TYPE_CODE)
            ->where('is_active', true)
            ->first();

        if (! $transactionType) {
            throw ValidationException::withMessages([
                'finance' => 'Tipe transaksi IN yang aktif belum tersedia.',
            ]);
        }

        $transactionCategory = TransactionCategory::query()
            ->where('transaction_type_id', $transactionType->transaction_type_id)
            ->where('transaction_categories_code', self::SALE_CATEGORY_CODE)
            ->where('is_active', true)
            ->first();

        if (! $transactionCategory) {
            throw ValidationException::withMessages([
                'finance' => 'Kategori transaksi SALE yang aktif belum tersedia.',
            ]);
        }

        return [$transactionType, $transactionCategory];
    }

    private function validatedSubtotalCents(SaleDetail $detail, int $index): int
    {
        $quantity = (int) $detail->quantity;
        $unitPriceCents = $this->toCents($detail->unit_price);
        $discountCents = $this->toCents($detail->discount_amount);

        if ($quantity < 1 || $unitPriceCents < 0 || $discountCents < 0) {
            throw ValidationException::withMessages([
                "details.$index.subtotal" => 'Jumlah, harga, atau diskon penjualan tidak valid.',
            ]);
        }

        $grossCents = $quantity * $unitPriceCents;

        if ($discountCents > $grossCents) {
            throw ValidationException::withMessages([
                "details.$index.discount_amount" => 'Diskon tidak boleh melebihi nilai item.',
            ]);
        }

        $subtotalCents = $grossCents - $discountCents;

        if ($subtotalCents !== $this->toCents($detail->subtotal)) {
            throw ValidationException::withMessages([
                "details.$index.subtotal" => 'Subtotal penjualan tidak sesuai.',
            ]);
        }

        return $subtotalCents;
    }

    private function postStockMovement(
        SaleDetail $detail,
        SaleGood $saleGood,
        ?Good $good,
        int $index
    ): void {
        if (
            ! $good
            || ! $good->is_active
            || ! $good->product
            || ! $good->product->is_active
            || $good->product->product_type !== 'goods'
        ) {
            throw ValidationException::withMessages([
                "details.$index.item_id" => 'Barang penjualan tidak aktif atau tidak ditemukan.',
            ]);
        }

        $quantity = (int) $detail->quantity;
        $stockBefore = (int) $good->stock_quantity;

        if ($stockBefore < $quantity) {
            throw ValidationException::withMessages([
                "details.$index.quantity" => 'Stok barang tidak mencukupi untuk penjualan.',
            ]);
        }

        $stockAfter = $stockBefore - $quantity;
        $movement = ProductMovement::query()->create([
            'goods_id' => $good->goods_id,
            'source_type' => 'SALE',
            'stock_before' => $stockBefore,
            'stock_in' => 0,
            'stock_out' => $quantity,
            'stock_after' => $stockAfter,
        ]);

        SaleMovement::query()->create([
            'product_movement_id' => $movement->product_movement_id,
            'sales_detail_id' => $detail->sales_detail_id,
        ]);

        $saleGood->update(['unit_cost' => $good->average_cost]);
        $good->update(['stock_quantity' => $stockAfter]);
    }

    private function validateServiceVariant(?ServiceVariant $variant, int $index, bool $allowInactive = false): void
    {
        if (
            ! $variant
            || ! $variant->service
            || ! $variant->service->product
            || $variant->service->product->product_type !== 'service'
            || (! $allowInactive && (! $variant->is_active
                || ! $variant->service->is_active
                || ! $variant->service->product->is_active))
        ) {
            throw ValidationException::withMessages([
                "details.$index.item_id" => 'Jasa penjualan tidak aktif atau tidak ditemukan.',
            ]);
        }
    }

    private function freshPostedSale(Sale $sale): Sale
    {
        return $sale->fresh([
            'user',
            'paymentAccount.balance',
            'transaction.details.account',
            'details.saleGood.good.product',
            'details.saleService.serviceVariant.service.product',
            'details.saleMovement.productMovement',
        ]);
    }

    private function toCents(int|float|string|null $amount): int
    {
        return (int) round((float) ($amount ?? 0) * 100);
    }

    private function fromCents(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }
}
