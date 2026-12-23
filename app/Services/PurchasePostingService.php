<?php

namespace App\Services;

use App\Models\Good;
use App\Models\ProductMovement;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\PurchaseMovement;
use App\Models\TransactionCategory;
use App\Models\TransactionType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchasePostingService
{
    private const PURCHASE_CATEGORY_CODE = 'PURCHASE';

    private const TRANSACTION_TYPE_CODE = 'OUT';

    public function __construct(
        protected FinancePostingService $financePostingService
    ) {}

    public function post(Purchase $purchase): Purchase
    {
        return DB::transaction(function () use ($purchase): Purchase {
            $lockedPurchase = Purchase::query()
                ->whereKey($purchase->purchase_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPurchase->status === 'posted' && $lockedPurchase->transaction_id !== null) {
                return $this->freshPostedPurchase($lockedPurchase);
            }

            if ($lockedPurchase->status !== 'submitted' || $lockedPurchase->transaction_id !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Pembelian tidak dapat diposting atau sudah pernah diposting.',
                ]);
            }

            if ($lockedPurchase->payment_account_id === null) {
                throw ValidationException::withMessages([
                    'payment_account_id' => 'Pilih akun pembayaran sebelum mengajukan pembelian.',
                ]);
            }

            [$transactionType, $transactionCategory] = $this->financeMaster();

            $details = PurchaseDetail::query()
                ->where('purchase_id', $lockedPurchase->purchase_id)
                ->orderBy('goods_id')
                ->orderBy('purchase_detail_id')
                ->lockForUpdate()
                ->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'details' => 'Pembelian harus memiliki setidaknya satu detail barang.',
                ]);
            }

            $calculatedTotalCents = 0;

            foreach ($details as $index => $detail) {
                $calculatedTotalCents += $this->postStockMovement($detail, $index);
            }

            if ($calculatedTotalCents !== $this->toCents($lockedPurchase->total_amount)) {
                throw ValidationException::withMessages([
                    'total_amount' => 'Total pembelian tidak sesuai dengan rincian barang.',
                ]);
            }

            $transaction = $this->financePostingService->post([
                'transaction_number' => 'TRX-PUR-'.Str::upper((string) Str::ulid()),
                'transaction_type_id' => $transactionType->transaction_type_id,
                'transaction_categories_id' => $transactionCategory->transaction_categories_id,
                'created_by_user_id' => $lockedPurchase->user_id,
                'source_type' => 'purchase',
                'transaction_date' => $lockedPurchase->purchase_date,
                'description' => 'Pembelian '.$lockedPurchase->purchase_number,
            ], [[
                'account_id' => $lockedPurchase->payment_account_id,
                'money_out' => $this->fromCents($calculatedTotalCents),
                'description' => 'Pembayaran '.$lockedPurchase->purchase_number,
            ]]);

            $lockedPurchase->update([
                'transaction_id' => $transaction->transaction_id,
                'status' => 'posted',
                'posted_at' => now(),
            ]);

            return $this->freshPostedPurchase($lockedPurchase);
        });
    }

    private function financeMaster(): array
    {
        $transactionType = TransactionType::query()
            ->where('transaction_type_code', self::TRANSACTION_TYPE_CODE)
            ->where('is_active', true)
            ->first();

        if (! $transactionType) {
            throw ValidationException::withMessages([
                'finance' => 'Tipe transaksi OUT yang aktif belum tersedia.',
            ]);
        }

        $transactionCategory = TransactionCategory::query()
            ->where('transaction_type_id', $transactionType->transaction_type_id)
            ->where('transaction_categories_code', self::PURCHASE_CATEGORY_CODE)
            ->where('is_active', true)
            ->first();

        if (! $transactionCategory) {
            throw ValidationException::withMessages([
                'finance' => 'Kategori transaksi PURCHASE yang aktif belum tersedia.',
            ]);
        }

        return [$transactionType, $transactionCategory];
    }

    private function postStockMovement(PurchaseDetail $detail, int $index): int
    {
        $good = Good::query()
            ->with('product')
            ->whereKey($detail->goods_id)
            ->lockForUpdate()
            ->first();

        if (! $good || ! $good->is_active || ! $good->product || ! $good->product->is_active) {
            throw ValidationException::withMessages([
                "details.$index.goods_id" => 'Barang pembelian tidak aktif atau tidak ditemukan.',
            ]);
        }

        $quantity = (int) $detail->quantity;
        $conversion = (int) $detail->conversion_quantity;
        $stockIn = $quantity * $conversion;

        if ($quantity < 1 || $conversion < 1 || $stockIn < 1) {
            throw ValidationException::withMessages([
                "details.$index.quantity" => 'Jumlah dan konversi barang harus lebih dari nol.',
            ]);
        }

        $stockBefore = (int) $good->stock_quantity;

        if ($stockBefore < 0) {
            throw ValidationException::withMessages([
                "details.$index.goods_id" => 'Stok barang tidak valid untuk diposting.',
            ]);
        }

        $stockAfter = $stockBefore + $stockIn;
        $purchasePriceCents = $this->toCents($detail->purchase_price);
        $detailTotalCents = $purchasePriceCents * $quantity;
        $stockValueBeforeCents = $this->toCents($good->average_cost) * $stockBefore;
        $averageCostCents = (int) round(
            ($stockValueBeforeCents + $detailTotalCents) / $stockAfter
        );

        $movement = ProductMovement::query()->create([
            'goods_id' => $good->goods_id,
            'source_type' => 'PURCHASE',
            'stock_before' => $stockBefore,
            'stock_in' => $stockIn,
            'stock_out' => 0,
            'stock_after' => $stockAfter,
        ]);

        PurchaseMovement::query()->create([
            'product_movement_id' => $movement->product_movement_id,
            'purchase_detail_id' => $detail->purchase_detail_id,
        ]);

        $good->update([
            'stock_quantity' => $stockAfter,
            'average_cost' => $this->fromCents($averageCostCents),
        ]);

        return $detailTotalCents;
    }

    private function toCents(int|float|string|null $amount): int
    {
        return (int) round((float) ($amount ?? 0) * 100);
    }

    private function fromCents(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }

    private function freshPostedPurchase(Purchase $purchase): Purchase
    {
        return $purchase->fresh([
            'supplier',
            'user',
            'paymentAccount.balance',
            'transaction.details.account',
            'details.good.product',
            'details.purchaseMovement.productMovement',
        ]);
    }
}
