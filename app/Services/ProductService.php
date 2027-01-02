<?php

namespace App\Services;

use App\Models\Good;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ProductService
{
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {

            $type = $data['product_type'];

            if (! in_array($type, ['goods', 'service'], true)) {
                throw new InvalidArgumentException('Tipe produk tidak valid.');
            }

            $existingGood = null;

            if (! empty($data['goods_id'])) {
                if ($type !== 'goods') {
                    throw ValidationException::withMessages([
                        'goods_id' => 'Barang hanya dapat dihubungkan ke produk berjenis barang.',
                    ]);
                }

                $existingGood = Good::query()->lockForUpdate()->find($data['goods_id']);

                if (! $existingGood || $existingGood->product_id !== null || ! $existingGood->is_active) {
                    throw ValidationException::withMessages([
                        'goods_id' => 'Barang tidak tersedia atau sudah terhubung ke produk lain. Muat ulang daftar barang.',
                    ]);
                }
            }

            // Simpan data utama produk.
            $product = Product::create(
                Arr::only($data, [
                    'product_code',
                    'product_name',
                    'description',
                    'selling_price',
                    'product_type',
                    'is_active',
                ])
            );

            if ($type === 'goods') {
                if ($existingGood) {
                    $existingGood->update([
                        'product_id' => $product->product_id,
                        'minimum_stock' => $data['minimum_stock'] ?? $existingGood->minimum_stock,
                        'is_active' => $data['is_active'] ?? true,
                    ]);
                } else {
                    // Stok barang baru dicatat melalui proses pembelian.
                    $product->goods()->create([
                        'stock_quantity' => 0,
                        'average_cost' => 0,
                        'minimum_stock' => $data['minimum_stock'] ?? 0,
                        'is_active' => $data['is_active'] ?? true,
                    ]);
                }
            } else {
                // Unit wajib diisi karena kolom unit_name
                // di database tidak boleh kosong.
                $product->service()->create([
                    'unit_name' => $data['unit_name'],
                    'is_active' => $data['is_active'] ?? true,
                ]);
            }

            return $product->load(['goods', 'service.serviceVariants']);
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {

            $product = Product::query()->lockForUpdate()->findOrFail($product->product_id);

            if (isset($data['product_type']) && $data['product_type'] !== $product->product_type) {
                throw ValidationException::withMessages([
                    'product_type' => 'Jenis produk yang sudah dibuat tidak dapat diubah.',
                ]);
            }

            if (isset($data['goods_id'])) {
                throw ValidationException::withMessages([
                    'goods_id' => 'Pengaitan barang hanya dapat dilakukan saat membuat produk.',
                ]);
            }

            // Tipe produk tidak boleh diganti sembarangan,
            // karena barang dan jasa mempunyai struktur berbeda.
            $product->update(
                Arr::only($data, [
                    'product_code',
                    'product_name',
                    'description',
                    'selling_price',
                    'is_active',
                ])
            );

            if ($product->product_type === 'goods') {
                $good = $product->goods()->firstOrFail();

                // Jangan mengubah stock_quantity dari sini.
                // Perubahan stok menjadi tanggung jawab
                // transaction engine.
                $good->update([
                    'minimum_stock' => $data['minimum_stock'],
                    'is_active' => $data['is_active'] ?? true,
                ]);
            } else {
                $service = $product->service()->firstOrFail();

                $service->update([
                    'unit_name' => $data['unit_name'],
                    'is_active' => $data['is_active'] ?? true,
                ]);
            }

            return $product->load(['goods', 'service.serviceVariants']);
        });
    }

    public function deactivate(Product $product): Product
    {
        return DB::transaction(function () use ($product) {

            $product->update(['is_active' => false]);

            if ($product->product_type === 'goods') {
                $product->goods()->update(['is_active' => false]);
            } else {
                $service = $product->service()->first();

                if ($service) {
                    $service->update(['is_active' => false]);

                    $service->serviceVariants()->update([
                        'is_active' => false,
                    ]);
                }
            }

            return $product->load(['goods', 'service.serviceVariants']);
        });
    }
}
