<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use InvalidArgumentException;

class ProductService
{
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {

            $type = $data['product_type'];

            if (! in_array($type, ['goods', 'service'], true)) {
                throw new InvalidArgumentException(
                    'Tipe produk tidak valid.'
                );
            }

            // Simpan data utama produk.
            $product = Product::create(
                Arr::only($data, [
                    'product_code',
                    'product_name',
                    'product_type',
                    'description',
                    'selling_price',
                    'is_active',
                ])
            );

            // Simpan detail sesuai tipe produk.
            if ($type === 'goods') {
                $product->goods()->create(
                    Arr::only($data, [
                        'stock',
                        'minimum_stock',
                    ])
                );
            }

            if ($type === 'service') {
                $product->service()->create([]);
            }

            return $product->load(['goods', 'service']);
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {

            $type = $product->product_type;

            $product->update(
                Arr::only($data, [
                    'product_code',
                    'product_name',
                    'description',
                    'selling_price',
                    'is_active',
                ])
            );

            if ($type === 'goods') {
                $product->goods()->updateOrCreate(
                    ['product_id' => $product->product_id],
                    Arr::only($data, [
                        'stock',
                        'minimum_stock',
                    ])
                );
            }

            if ($type === 'service') {
                $product->service()->firstOrCreate([]);
            }

            return $product->load(['goods', 'service']);
        });
    }

    public function deactivate(Product $product): Product
    {
        $product->update(['is_active' => false]);

        return $product;
    }
}
