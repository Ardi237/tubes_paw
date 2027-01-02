<?php

namespace App\Services;

use App\Events\PurchaseSubmitted;
use App\Models\Account;
use App\Models\GoodsSupplier;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\StoreProfile;
use App\Models\Supplier;
use App\Models\SysUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function createDraft(array $data, int $userId, ?string $purchaseGroupNumber = null): Purchase
    {
        return DB::transaction(function () use ($data, $userId, $purchaseGroupNumber) {

            $supplier = Supplier::where('is_active', true)
                ->findOrFail($data['supplier_id']);
            $user = SysUser::query()->findOrFail($userId);
            $store = StoreProfile::query()->where('store_key', StoreProfile::MAIN_STORE_KEY)->first();
            $documentId = Str::upper((string) Str::ulid());
            $groupNumber = $purchaseGroupNumber ?? 'GRP-'.Str::upper((string) Str::ulid());

            if (trim($groupNumber) === '' || strlen($groupNumber) > 50) {
                throw ValidationException::withMessages([
                    'purchase_group_number' => 'Nomor kelompok pembelian wajib terisi dan maksimal 50 karakter.',
                ]);
            }

            $purchase = Purchase::create([
                'supplier_id' => $supplier->supplier_id,
                'user_id' => $userId,
                'purchase_number' => 'PUR-'.$documentId,
                'po_number' => 'PO-'.$documentId,
                'po_issued_at' => now(),
                'purchase_group_number' => $groupNumber,
                'supplier_code_snapshot' => $supplier->supplier_code,
                'supplier_name_snapshot' => $supplier->supplier_name,
                'supplier_address_snapshot' => $supplier->address,
                'supplier_phone_snapshot' => $supplier->phone,
                'store_name_snapshot' => $store?->name ?? StoreProfile::DEFAULT_NAME,
                'store_address_snapshot' => $store?->address ?? StoreProfile::DEFAULT_ADDRESS,
                'created_by_name_snapshot' => $user->username,
                'document_snapshotted_at' => now(),
                'document_snapshot_source' => 'captured',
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
                    'product_code_snapshot' => $good->product->product_code,
                    'item_name_snapshot' => $good->product->product_name,
                    'supplier_product_code_snapshot' => $mapping->supplier_product_code,
                    'supplier_product_name_snapshot' => $mapping->supplier_product_name,
                    'purchase_unit_name_snapshot' => $mapping->purchase_unit_name,
                    'stock_unit_name_snapshot' => $mapping->stock_unit_name,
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

            $paymentAccount = Account::query()->where('is_active', true)->find($paymentAccountId);

            if (! $paymentAccount) {
                throw ValidationException::withMessages([
                    'payment_account_id' => 'Akun pembayaran aktif tidak ditemukan.',
                ]);
            }

            $lockedPurchase->update([
                'status' => 'submitted',
                'payment_account_id' => $paymentAccountId,
                'payment_account_name_snapshot' => $paymentAccount->account_name,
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
        return DB::transaction(function () use ($purchase): Purchase {
            $locked = Purchase::query()->whereKey($purchase->purchase_id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Hanya pembelian draft yang dapat dibatalkan.']);
            }
            $locked->update(['status' => 'cancelled']);

            return $locked;
        });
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
