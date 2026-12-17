<?php

namespace App\Services;

use App\Models\Good;
use App\Models\Supplier;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SupplierService
{
    public function create(array $data): Supplier
    {
        return Supplier::create(
            Arr::only($data, [
                'supplier_code',
                'supplier_name',
                'contact_person',
                'phone',
                'email',
                'address',
                'is_active',
            ])
        );
    }

    public function update(Supplier $supplier, array $data): Supplier
    {
        $supplier->update(
            Arr::only($data, [
                'supplier_code',
                'supplier_name',
                'contact_person',
                'phone',
                'email',
                'address',
                'is_active',
            ])
        );

        return $supplier;
    }

    public function deactivate(Supplier $supplier): Supplier
    {
        $supplier->update(['is_active' => false]);

        return $supplier;
    }

    public function addGood(Supplier $supplier, array $data)
    {
        return DB::transaction(function () use ($supplier, $data) {

            $good = Good::with('product')
                ->where('is_active', true)
                ->findOrFail($data['goods_id']);

            if (! $good->product || ! $good->product->is_active) {
                throw new InvalidArgumentException(
                    'Produk tidak aktif atau tidak ditemukan.'
                );
            }

            return $supplier->goodsSuppliers()->updateOrCreate(
                ['goods_id' => $good->goods_id],
                [
                    'supplier_product_code' => $data['supplier_product_code'] ?? null,
                    'supplier_product_name' => $data['supplier_product_name'] ?? null,
                    'conversion_quantity' => $data['conversion_quantity'],
                    'purchase_price' => $data['purchase_price'],
                    'minimum_order_quantity' => $data['minimum_order_quantity'],
                    'is_active' => true,
                ]
            );
        });
    }

    public function deactivateGood($goodsSupplier): void
    {
        $goodsSupplier->update(['is_active' => false]);
    }
}
