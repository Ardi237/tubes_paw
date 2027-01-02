<?php

namespace App\Services;

use App\Models\AccountBalance;
use App\Models\Good;
use App\Models\GoodsSupplier;
use App\Models\Purchase;
use App\Models\SysUser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PurchaseCheckoutService
{
    private const MAX_CENTS = 999999999999999;

    private const MAX_STOCK = 2147483647;

    public function __construct(private PurchaseService $purchaseService) {}

    public function confirm(array $input, int $userId): Collection
    {
        $data = Validator::make($input, [
            'checkout_key' => ['required', 'uuid'],
            'purchase_date' => ['required', 'date'],
            'payment_account_id' => ['required', 'integer', 'min:1'],
            'receipt_confirmed' => ['required', 'accepted'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'details' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'details.*.goods_supplier_id' => ['required', 'integer', 'min:1', 'distinct'],
            'details.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'details.*.purchase_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
        ])->validate();

        $canonical = [
            'purchase_date' => Carbon::parse($data['purchase_date'])->toDateTimeString(),
            'payment_account_id' => (int) $data['payment_account_id'],
            'notes' => trim($data['notes'] ?? '') ?: null,
            'details' => collect($data['details'])->map(fn ($item) => [
                'goods_supplier_id' => (int) $item['goods_supplier_id'],
                'quantity' => (int) $item['quantity'],
                'purchase_price' => isset($item['purchase_price']) && $item['purchase_price'] !== ''
                    ? $this->fromCents($this->toCents($item['purchase_price'])) : null,
            ])->sortBy('goods_supplier_id')->values()->all(),
        ];
        $hash = hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($data, $canonical, $hash, $userId): Collection {
            SysUser::query()->findOrFail($userId);
            DB::table('purchase_checkouts')->insertOrIgnore([
                'checkout_key' => strtolower($data['checkout_key']),
                'user_id' => $userId,
                'payload_hash' => $hash,
                'purchase_group_number' => 'GRP-'.Str::upper((string) Str::ulid()),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $checkout = DB::table('purchase_checkouts')->where('checkout_key', strtolower($data['checkout_key']))
                ->lockForUpdate()->first();

            if (! $checkout || (int) $checkout->user_id !== $userId || ! hash_equals($checkout->payload_hash, $hash)) {
                throw ValidationException::withMessages([
                    'checkout_key' => 'Konfirmasi ini sudah digunakan untuk data pembelian lain. Muat ulang formulir untuk pembelian baru.',
                ]);
            }

            if ($checkout->completed_at !== null) {
                return $this->completedPurchases($checkout->purchase_group_number);
            }

            $mappings = GoodsSupplier::query()->with('good.product', 'supplier')
                ->whereIn('goods_supplier_id', array_column($canonical['details'], 'goods_supplier_id'))
                ->orderBy('goods_supplier_id')->lockForUpdate()->get()->keyBy('goods_supplier_id');
            $goods = Good::query()->whereIn('goods_id', $mappings->pluck('goods_id')->unique())
                ->orderBy('goods_id')->lockForUpdate()->get()->keyBy('goods_id');
            $groups = [];
            $stockIn = [];
            $totalCents = 0;

            foreach ($data['details'] as $index => $item) {
                $mapping = $mappings->get((int) $item['goods_supplier_id']);
                $good = $mapping ? $goods->get($mapping->goods_id) : null;

                if (! $mapping || ! $mapping->is_active || ! $mapping->supplier?->is_active ||
                    ! $good?->is_active || ! $mapping->good?->product?->is_active ||
                    $mapping->good->product->product_type !== 'goods') {
                    throw ValidationException::withMessages([
                        "details.$index.goods_supplier_id" => 'Barang atau supplier tidak aktif atau tidak tersedia. Periksa kembali pilihan barang.',
                    ]);
                }

                $quantity = (int) $item['quantity'];
                $conversion = (int) $mapping->conversion_quantity;
                if ($quantity < max(1, (int) $mapping->minimum_order_quantity) || $conversion < 1) {
                    throw ValidationException::withMessages([
                        "details.$index.quantity" => 'Jumlah harus memenuhi minimum order dan konversi barang harus valid.',
                    ]);
                }
                $price = isset($item['purchase_price']) && $item['purchase_price'] !== ''
                    ? $item['purchase_price'] : $mapping->purchase_price;
                $priceCents = $this->toCents($price);
                if ($priceCents > intdiv(self::MAX_CENTS - $totalCents, $quantity)) {
                    throw ValidationException::withMessages(['details' => 'Total pembelian melebihi batas nominal yang dapat disimpan.']);
                }
                $subtotal = $quantity * $priceCents;
                $totalCents += $subtotal;
                $stockIn[$good->goods_id] = ($stockIn[$good->goods_id] ?? 0) + $quantity * $conversion;
                if ($good->stock_quantity < 0 || $stockIn[$good->goods_id] > self::MAX_STOCK - $good->stock_quantity) {
                    throw ValidationException::withMessages(["details.$index.quantity" => 'Jumlah pembelian melebihi kapasitas stok barang.']);
                }
                $supplierId = $mapping->supplier_id;
                $groups[$supplierId]['total'] = ($groups[$supplierId]['total'] ?? 0) + $subtotal;
                $groups[$supplierId]['details'][] = [
                    'goods_supplier_id' => $mapping->goods_supplier_id,
                    'quantity' => $quantity,
                    'purchase_price' => $this->fromCents($priceCents),
                ];
            }

            foreach ($groups as $group) {
                if ($group['total'] <= 0) {
                    throw ValidationException::withMessages(['details' => 'Total pembelian setiap supplier harus lebih dari nol.']);
                }
            }

            $balance = AccountBalance::query()->where('account_id', $canonical['payment_account_id'])
                ->whereHas('account', fn ($query) => $query->where('is_active', true))
                ->lockForUpdate()->first();
            if (! $balance || $this->toCents($balance->current_balance) < $totalCents) {
                throw ValidationException::withMessages([
                    'payment_account_id' => 'Akun pembayaran tidak tersedia atau saldonya tidak cukup untuk seluruh pembelian.',
                ]);
            }

            ksort($groups, SORT_NUMERIC);
            foreach ($groups as $supplierId => $group) {
                $purchase = $this->purchaseService->createDraft([
                    'supplier_id' => $supplierId,
                    'purchase_date' => $canonical['purchase_date'],
                    'notes' => $canonical['notes'],
                    'details' => $group['details'],
                ], $userId, $checkout->purchase_group_number);
                $posted = $this->purchaseService->submit($purchase, $canonical['payment_account_id']);
                if ($posted->status !== 'posted' || $posted->transaction_id === null) {
                    throw new RuntimeException('Pembelian belum berhasil diposting. Seluruh konfirmasi dibatalkan.');
                }
            }

            DB::table('purchase_checkouts')->where('checkout_key', $checkout->checkout_key)
                ->update(['completed_at' => now(), 'updated_at' => now()]);

            return $this->completedPurchases($checkout->purchase_group_number);
        }, 3);
    }

    private function completedPurchases(string $group): Collection
    {
        $purchases = Purchase::query()->where('purchase_group_number', $group)->orderBy('supplier_id')->lockForUpdate()->get();
        if ($purchases->isEmpty() || $purchases->contains(fn ($purchase) => $purchase->status !== 'posted' || $purchase->transaction_id === null)) {
            throw new RuntimeException('Hasil konfirmasi pembelian tidak lengkap. Periksa riwayat pembelian.');
        }

        return $purchases;
    }

    private function toCents(int|float|string $amount): int
    {
        $amount = (string) $amount;
        if (! preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $amount)) {
            throw ValidationException::withMessages(['details' => 'Nominal harga atau saldo tidak valid.']);
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
