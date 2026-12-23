<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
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
                // Barang baru dimulai dengan stok nol.
                // Stok masuk dicatat melalui proses pembelian.
                $product->goods()->create([
                    'stock_quantity' => 0,
                    'average_cost' => 0,
                    'minimum_stock' => $data['minimum_stock'] ?? 0,
                    'is_active' => $data['is_active'] ?? true,
                ]);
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
