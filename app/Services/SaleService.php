<?php

namespace App\Services;

use App\Events\SaleSubmitted;
use App\Models\Good;
use App\Models\Account;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SaleGood;
use App\Models\SalePayment;
use App\Models\SaleService as SaleServiceItem;
use App\Models\ServiceVariant;
use App\Models\StoreProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

class SaleService
{
    public function createDraft(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId): Sale {
            $sale = Sale::query()->create([
                'user_id' => $userId,
                'sales_number' => 'SAL-'.Str::upper((string) Str::ulid()),
                'sales_date' => $data['sales_date'],
                'status' => Sale::STATUS_DRAFT,
                'total_amount' => '0.00',
                'description' => $data['description'] ?? null,
            ]);

            $this->storeDetails($sale, $data['details'] ?? []);

            return $this->freshDraft($sale);
        }, 3);
    }

    public function acceptTitipOrder(array $data, int $userId): Sale
    {
        $phone = $this->normalizeWhatsapp($data['whatsapp_number'] ?? null);
        $items = $data['details'] ?? [];

        foreach ($items as $index => $item) {
            if (($item['item_type'] ?? null) !== 'service') {
                throw ValidationException::withMessages([
                    "details.$index.item_type" => 'Pesanan titip hanya dapat berisi jasa.',
                ]);
            }
        }

        return DB::transaction(function () use ($data, $userId, $phone, $items): Sale {
            $acceptedAt = now();
            $store = StoreProfile::query()->where('store_key', StoreProfile::MAIN_STORE_KEY)->first();
            $sale = Sale::query()->create([
                'user_id' => $userId,
                'sales_number' => 'SAL-'.Str::upper((string) Str::ulid()),
                'sales_date' => $acceptedAt,
                'status' => Sale::STATUS_DRAFT,
                'total_amount' => '0.00',
                'order_mode' => Sale::ORDER_MODE_TITIP,
                'whatsapp_number' => $phone,
                'job_note' => $data['job_note'] ?? null,
                'pickup_due_at' => $data['pickup_due_at'] ?? null,
            ]);

            $this->storeDetails($sale, $items);
            $sale->update([
                'accepted_at' => $acceptedAt,
                'invoice_number' => 'INV-'.str_pad((string) $sale->sales_id, 8, '0', STR_PAD_LEFT),
                'invoice_issued_at' => $acceptedAt,
                'store_profile_id' => $store?->store_profile_id,
                'store_name_snapshot' => $store?->name ?? StoreProfile::DEFAULT_NAME,
                'store_address_snapshot' => $store?->address ?? StoreProfile::DEFAULT_ADDRESS,
            ]);

            return $this->freshDraft($sale);
        }, 3);
    }

    public function updateDraft(Sale $sale, array $data): Sale
    {
        return DB::transaction(function () use ($sale, $data): Sale {
            $lockedSale = Sale::query()
                ->whereKey($sale->sales_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureDraft($lockedSale, 'diubah');
            $this->ensureNotAccepted($lockedSale);
            $this->deleteDetails($lockedSale);

            $lockedSale->update([
                'sales_date' => $data['sales_date'],
                'description' => $data['description'] ?? null,
                'total_amount' => '0.00',
            ]);

            $this->storeDetails($lockedSale, $data['details'] ?? []);

            return $this->freshDraft($lockedSale);
        }, 3);
    }

    public function cancelDraft(Sale $sale): Sale
    {
        return DB::transaction(function () use ($sale): Sale {
            $lockedSale = Sale::query()
                ->whereKey($sale->sales_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureDraft($lockedSale, 'dibatalkan');
            $this->ensureNotAccepted($lockedSale);
            $lockedSale->update(['status' => Sale::STATUS_CANCELLED]);

            return $this->freshDraft($lockedSale);
        }, 3);
    }

    public function cancelAcceptedTitipOrder(Sale $sale, int $actorId, string $reason): Sale
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) {
            throw ValidationException::withMessages([
                'cancellation_reason' => 'Alasan pembatalan wajib diisi, maksimal 500 karakter.',
            ]);
        }

        return DB::transaction(function () use ($sale, $actorId, $reason): Sale {
            $lockedSale = Sale::query()
                ->whereKey($sale->sales_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureDraft($lockedSale, 'dibatalkan');
            if ($lockedSale->order_mode !== Sale::ORDER_MODE_TITIP || $lockedSale->accepted_at === null) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pesanan titip yang diterima dapat dibatalkan dengan alasan.',
                ]);
            }

            $lockedSale->update([
                'status' => Sale::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by_user_id' => $actorId,
                'cancellation_reason' => $reason,
            ]);

            return $this->freshDraft($lockedSale);
        }, 3);
    }

    public function submit(Sale $sale, int $paymentAccountId, array $paymentData): Sale
    {
        return DB::transaction(function () use ($sale, $paymentAccountId, $paymentData): Sale {
            $lockedSale = Sale::query()
                ->whereKey($sale->sales_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSale->order_mode === Sale::ORDER_MODE_TITIP
                && $lockedSale->status === Sale::STATUS_POSTED) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan titip ini sudah lunas dan tidak dapat dibayar lagi.',
                ]);
            }

            if ($lockedSale->status === Sale::STATUS_POSTED && $lockedSale->transaction_id !== null) {
                return $this->freshPostedSale($lockedSale);
            }

            $this->ensureDraft($lockedSale, 'diajukan');
            if ($lockedSale->order_mode === Sale::ORDER_MODE_TITIP && $lockedSale->payment()->exists()) {
                throw ValidationException::withMessages([
                    'payment' => 'Pesanan titip ini sudah memiliki pembayaran.',
                ]);
            }
            $method = $paymentData['payment_method'] ?? null;
            if (! in_array($method, ['cash', 'non_cash'], true)) {
                throw ValidationException::withMessages(['payment_method' => 'Metode pembayaran tidak valid.']);
            }

            $account = Account::query()
                ->with('accountType')
                ->whereKey($paymentAccountId)
                ->where('is_active', true)
                ->whereHas('balance')
                ->lockForUpdate()
                ->first();
            if (! $account || ! $account->accountType?->is_active
                || (($account->accountType->account_type_code === 'CASH') !== ($method === 'cash'))) {
                throw ValidationException::withMessages(['payment_account_id' => 'Akun penerimaan tidak sesuai dengan metode pembayaran.']);
            }
            if ($lockedSale->order_mode === Sale::ORDER_MODE_TITIP
                && $method === 'non_cash'
                && $account->accountType->account_type_code !== 'QRIS') {
                throw ValidationException::withMessages([
                    'payment_account_id' => 'Pembayaran non-tunai pesanan titip harus masuk ke akun QRIS.',
                ]);
            }

            $details = $lockedSale->details()->lockForUpdate()->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages(['details' => 'Penjualan harus memiliki item.']);
            }
            $totalCents = 0;
            foreach ($details as $index => $detail) {
                $gross = (int) $detail->quantity * $this->toCents($detail->unit_price);
                $discount = $this->toCents($detail->discount_amount);
                $lineTotal = $gross - $discount;
                if ($detail->quantity < 1 || $this->toCents($detail->unit_price) < 0
                    || $discount < 0 || $lineTotal < 0
                    || $lineTotal !== $this->toCents($detail->subtotal)) {
                    throw ValidationException::withMessages(["details.$index.subtotal" => 'Rincian penjualan tidak sesuai.']);
                }
                $totalCents += $lineTotal;
            }
            if ($totalCents < 1 || $totalCents !== $this->toCents($lockedSale->total_amount)) {
                throw ValidationException::withMessages(['total_amount' => 'Total penjualan tidak sesuai dengan rincian.']);
            }

            $cashReceivedCents = null;
            $changeCents = 0;
            if ($method === 'cash') {
                $cashReceived = (string) ($paymentData['cash_received'] ?? '');
                if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $cashReceived)) {
                    throw ValidationException::withMessages(['cash_received' => 'Masukkan uang tunai dengan maksimal dua angka desimal.']);
                }
                $cashReceivedCents = $this->toCents($cashReceived);
                if ($cashReceivedCents < $totalCents) {
                    throw ValidationException::withMessages(['cash_received' => 'Uang diterima kurang dari total penjualan.']);
                }
                $changeCents = $cashReceivedCents - $totalCents;
            } elseif (! in_array($paymentData['payment_confirmed'] ?? null, ['1', 1, true, 'on', 'yes'], true)) {
                throw ValidationException::withMessages(['payment_confirmed' => 'Konfirmasi pembayaran non-tunai terlebih dahulu.']);
            }

            SalePayment::query()->create([
                'sales_id' => $lockedSale->sales_id,
                'method' => $method,
                'paid_amount' => $this->fromCents($totalCents),
                'cash_received' => $cashReceivedCents === null ? null : $this->fromCents($cashReceivedCents),
                'change_amount' => $this->fromCents($changeCents),
                'reference' => $method === 'non_cash' ? ($paymentData['payment_reference'] ?? null) : null,
                'confirmed_at' => now(),
            ]);

            $lockedSale->update([
                'status' => Sale::STATUS_SUBMITTED,
                'payment_account_id' => $paymentAccountId,
                'submitted_at' => now(),
            ]);

            SaleSubmitted::dispatch($lockedSale);

            $postedSale = $lockedSale->fresh();
            if (! $postedSale || $postedSale->status !== Sale::STATUS_POSTED
                || $postedSale->transaction_id === null) {
                throw new LogicException('Posting penjualan tidak selesai; pembayaran dibatalkan.');
            }

            return $this->freshPostedSale($postedSale);
        }, 3);
    }

    private function storeDetails(Sale $sale, array $items): void
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'details' => 'Penjualan harus memiliki setidaknya satu detail.',
            ]);
        }

        $seenItems = [];
        $totalCents = 0;

        foreach ($items as $index => $item) {
            $itemType = (string) ($item['item_type'] ?? '');
            $itemId = (int) ($item['item_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);
            $itemKey = "$itemType:$itemId";

            if (! in_array($itemType, ['goods', 'service'], true)) {
                throw ValidationException::withMessages([
                    "details.$index.item_type" => 'Jenis item penjualan tidak valid.',
                ]);
            }

            if ($itemId < 1) {
                throw ValidationException::withMessages([
                    "details.$index.item_id" => 'Item penjualan tidak valid.',
                ]);
            }

            if ($quantity < 1 || $quantity > 1000000) {
                throw ValidationException::withMessages([
                    "details.$index.quantity" => 'Jumlah item harus antara 1 dan 1.000.000.',
                ]);
            }

            if (isset($seenItems[$itemKey])) {
                throw ValidationException::withMessages([
                    "details.$index.item_id" => 'Item yang sama tidak boleh muncul lebih dari satu kali.',
                ]);
            }

            $seenItems[$itemKey] = true;
            $discountCents = $this->toCents($item['discount_amount'] ?? 0);

            if ($discountCents < 0) {
                throw ValidationException::withMessages([
                    "details.$index.discount_amount" => 'Diskon tidak boleh bernilai negatif.',
                ]);
            }

            if ($itemType === 'goods') {
                [$priceCents, $itemModel] = $this->resolveGood($itemId, $index);
            } else {
                [$priceCents, $itemModel] = $this->resolveServiceVariant($itemId, $index);
            }

            $grossCents = $priceCents * $quantity;

            if ($discountCents > $grossCents) {
                throw ValidationException::withMessages([
                    "details.$index.discount_amount" => 'Diskon tidak boleh melebihi nilai item.',
                ]);
            }

            $subtotalCents = $grossCents - $discountCents;
            $itemName = $itemType === 'goods'
                ? $itemModel->product->product_name
                : $itemModel->service->product->product_name.' - '.$itemModel->variant_name;
            $detail = SaleDetail::query()->create([
                'sales_id' => $sale->sales_id,
                'quantity' => $quantity,
                'unit_price' => $this->fromCents($priceCents),
                'discount_amount' => $this->fromCents($discountCents),
                'subtotal' => $this->fromCents($subtotalCents),
                'item_name_snapshot' => $itemName,
            ]);

            if ($itemType === 'goods') {
                SaleGood::query()->create([
                    'sales_detail_id' => $detail->sales_detail_id,
                    'goods_id' => $itemModel->goods_id,
                    'unit_cost' => null,
                ]);
            } else {
                SaleServiceItem::query()->create([
                    'sales_detail_id' => $detail->sales_detail_id,
                    'service_variant_id' => $itemModel->service_variant_id,
                ]);
            }

            $totalCents += $subtotalCents;
        }

        if ($totalCents < 1) {
            throw ValidationException::withMessages([
                'total_amount' => 'Total penjualan harus lebih dari nol.',
            ]);
        }

        $sale->update(['total_amount' => $this->fromCents($totalCents)]);
    }

    private function resolveGood(int $goodsId, int $index): array
    {
        $good = Good::query()
            ->with('product')
            ->whereKey($goodsId)
            ->where('is_active', true)
            ->whereHas('product', function ($query): void {
                $query->where('product_type', 'goods')
                    ->where('is_active', true);
            })
            ->first();

        if (! $good || ! $good->product) {
            throw ValidationException::withMessages([
                "details.$index.item_id" => 'Barang tidak aktif atau tidak ditemukan.',
            ]);
        }

        return [$this->toCents($good->product->selling_price), $good];
    }

    private function resolveServiceVariant(int $variantId, int $index): array
    {
        $variant = ServiceVariant::query()
            ->with('service.product')
            ->whereKey($variantId)
            ->where('is_active', true)
            ->whereHas('service', function ($query): void {
                $query->where('is_active', true)
                    ->whereHas('product', function ($productQuery): void {
                        $productQuery->where('product_type', 'service')
                            ->where('is_active', true);
                    });
            })
            ->first();

        if (! $variant || ! $variant->service || ! $variant->service->product) {
            throw ValidationException::withMessages([
                "details.$index.item_id" => 'Varian jasa tidak aktif atau tidak ditemukan.',
            ]);
        }

        return [$this->toCents($variant->selling_price), $variant];
    }

    private function deleteDetails(Sale $sale): void
    {
        $detailIds = SaleDetail::query()
            ->where('sales_id', $sale->sales_id)
            ->pluck('sales_detail_id');

        if ($detailIds->isEmpty()) {
            return;
        }

        SaleGood::query()->whereIn('sales_detail_id', $detailIds)->delete();
        SaleServiceItem::query()->whereIn('sales_detail_id', $detailIds)->delete();
        SaleDetail::query()->whereIn('sales_detail_id', $detailIds)->delete();
    }

    private function ensureDraft(Sale $sale, string $action): void
    {
        if ($sale->status !== Sale::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Hanya penjualan draft yang dapat $action.",
            ]);
        }
    }

    private function ensureNotAccepted(Sale $sale): void
    {
        if ($sale->order_mode === Sale::ORDER_MODE_TITIP && $sale->accepted_at !== null) {
            throw ValidationException::withMessages([
                'status' => 'Pesanan titip yang sudah diterima tidak dapat diubah. Batalkan dengan alasan lalu buat pesanan baru.',
            ]);
        }
    }

    public function normalizeWhatsapp(mixed $number): string
    {
        if (! is_string($number)) {
            throw ValidationException::withMessages([
                'whatsapp_number' => 'Masukkan nomor WhatsApp pelanggan.',
            ]);
        }

        $phone = preg_replace('/[\s().-]/', '', trim($number));
        if (str_starts_with($phone, '+62')) {
            $phone = substr($phone, 1);
        } elseif (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        if (! preg_match('/^628\d{8,11}$/', $phone)) {
            throw ValidationException::withMessages([
                'whatsapp_number' => 'Nomor WhatsApp harus berupa nomor seluler Indonesia yang valid.',
            ]);
        }

        return $phone;
    }

    private function freshDraft(Sale $sale): Sale
    {
        return $sale->fresh([
            'user',
            'details.saleGood.good.product',
            'details.saleService.serviceVariant.service.product',
        ]);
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
