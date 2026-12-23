<?php

namespace App\Services;

use App\Events\PurchaseSubmitted;
use App\Models\GoodsSupplier;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function createDraft(array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($data, $userId) {

            $supplier = Supplier::where('is_active', true)
                ->findOrFail($data['supplier_id']);

            $purchase = Purchase::create([
                'supplier_id' => $supplier->supplier_id,
                'user_id' => $userId,
                'purchase_number' => 'PO-'.
                    now()->format('YmdHis').'-'.
                    Str::upper(Str::random(4)),
                'purchase_date' => $data['purchase_date'],
                'status' => 'draft',
                'total_amount' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            $totalCents = 0;

            foreach ($data['details'] as $index => $item) {

                $mapping = GoodsSupplier::with([
                    'good.product',
                    'supplier',
                ])
                    ->where('supplier_id', $supplier->supplier_id)
                    ->where('is_active', true)
                    ->find($item['goods_supplier_id']);

                if (! $mapping) {
                    throw ValidationException::withMessages([
                        "details.$index.goods_supplier_id" => 'Barang tidak terdaftar pada supplier yang dipilih.',
                    ]);
                }

                $good = $mapping->good;

                if (
                    ! $good ||
                    ! $good->is_active ||
                    ! $good->product ||
                    ! $good->product->is_active
                ) {
                    throw ValidationException::withMessages([
                        "details.$index.goods_supplier_id" => 'Barang tidak aktif atau tidak tersedia.',
                    ]);
                }

                $quantity = (int) $item['quantity'];

                if ($quantity < $mapping->minimum_order_quantity) {
                    throw ValidationException::withMessages([
                        "details.$index.quantity" => 'Jumlah pembelian kurang dari minimum order supplier.',
                    ]);
                }

                // Harga boleh diubah saat pembelian.
                // Jika kosong, gunakan harga yang tersimpan
                // pada relasi supplier dan barang.
                $priceCents = isset($item['purchase_price'])
                    ? $this->toCents($item['purchase_price'])
                    : $this->toCents($mapping->purchase_price);

                $conversion = (int) $mapping->conversion_quantity;

                $subtotalCents = $quantity * $priceCents;

                PurchaseDetail::create([
                    'purchase_id' => $purchase->purchase_id,
                    'goods_id' => $good->goods_id,
                    'goods_supplier_id' => $mapping->goods_supplier_id,
                    'quantity' => $quantity,
                    'conversion_quantity' => $conversion,
                    'purchase_price' => $this->fromCents($priceCents),
                    'subtotal' => $this->fromCents($subtotalCents),
                ]);

                $totalCents += $subtotalCents;
            }

            $purchase->update([
                'total_amount' => $this->fromCents($totalCents),
            ]);

            return $purchase->load([
                'supplier',
                'user',
                'details.good.product',
                'details.goodsSupplier',
            ]);
        });
    }

    public function submit(Purchase $purchase, int $paymentAccountId): Purchase
    {
        return DB::transaction(function () use ($purchase, $paymentAccountId): Purchase {
            $lockedPurchase = Purchase::where(
                'purchase_id',
                $purchase->purchase_id
            )->lockForUpdate()->firstOrFail();

            if ($lockedPurchase->status === 'posted' && $lockedPurchase->transaction_id !== null) {
                return $this->freshPostedPurchase($lockedPurchase);
            }

            if ($lockedPurchase->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pembelian draft yang dapat diajukan.',
                ]);
            }

            $lockedPurchase->update([
                'status' => 'submitted',
                'payment_account_id' => $paymentAccountId,
                'submitted_at' => now(),
            ]);

            $submittedPurchase = $lockedPurchase->load([
                'supplier',
                'details.good.product',
            ]);

            PurchaseSubmitted::dispatch($submittedPurchase);

            return $this->freshPostedPurchase($lockedPurchase);
        }, 3);
    }

    public function cancel(Purchase $purchase): Purchase
    {
        if ($purchase->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => 'Hanya pembelian draft yang dapat dibatalkan.',
            ]);
        }

        $purchase->update([
            'status' => 'cancelled',
        ]);

        return $purchase;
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

    private function toCents(int|float|string|null $amount): int
    {
        return (int) round((float) ($amount ?? 0) * 100);
    }

    private function fromCents(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }
}
