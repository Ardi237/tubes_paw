<?php

namespace App\Services;

use App\Events\SaleSubmitted;
use App\Models\Good;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SaleGood;
use App\Models\SaleService as SaleServiceItem;
use App\Models\ServiceVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

    public function updateDraft(Sale $sale, array $data): Sale
    {
        return DB::transaction(function () use ($sale, $data): Sale {
            $lockedSale = Sale::query()
                ->whereKey($sale->sales_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureDraft($lockedSale, 'diubah');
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
            $lockedSale->update(['status' => Sale::STATUS_CANCELLED]);

            return $this->freshDraft($lockedSale);
        }, 3);
    }

    public function submit(Sale $sale, int $paymentAccountId): Sale
    {
        return DB::transaction(function () use ($sale, $paymentAccountId): Sale {
            $lockedSale = Sale::query()
                ->whereKey($sale->sales_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSale->status === Sale::STATUS_POSTED && $lockedSale->transaction_id !== null) {
                return $this->freshPostedSale($lockedSale);
            }

            $this->ensureDraft($lockedSale, 'diajukan');
            $lockedSale->update([
                'status' => Sale::STATUS_SUBMITTED,
                'payment_account_id' => $paymentAccountId,
                'submitted_at' => now(),
            ]);

            SaleSubmitted::dispatch($lockedSale);

            return $this->freshPostedSale($lockedSale);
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
            $detail = SaleDetail::query()->create([
                'sales_id' => $sale->sales_id,
                'quantity' => $quantity,
                'unit_price' => $this->fromCents($priceCents),
                'discount_amount' => $this->fromCents($discountCents),
                'subtotal' => $this->fromCents($subtotalCents),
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
