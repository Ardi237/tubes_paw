<?php

namespace Database\Seeders;

use App\Models\GoodsSupplier;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PhotocopyDemoSupplierSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Supplier dummy hanya boleh diisi pada lingkungan non-production.');
        }

        DB::transaction(function (): void {
            foreach ($this->suppliers() as $definition) {
                $supplier = Supplier::query()->firstOrCreate(
                    ['supplier_code' => $definition['code']],
                    [
                        'supplier_name' => $definition['name'],
                        'address' => $definition['address'],
                        'is_active' => true,
                    ]
                );

                foreach ($definition['goods'] as [$code, $price, $conversion, $purchaseUnit, $stockUnit]) {
                    $product = Product::query()->with('goods')->where('product_code', $code)->first();

                    if (! $product || $product->product_type !== 'goods' || $product->goods->count() !== 1) {
                        throw new RuntimeException("Barang {$code} belum tersedia atau pengaitannya tidak valid. Jalankan PhotocopyDemoCatalogSeeder dan products:audit-links terlebih dahulu.");
                    }

                    GoodsSupplier::query()->firstOrCreate(
                        ['goods_id' => $product->goods->first()->goods_id, 'supplier_id' => $supplier->supplier_id],
                        [
                            'supplier_product_code' => $definition['sku_prefix'].'-'.substr($code, 5),
                            'supplier_product_name' => $product->product_name.' / '.$purchaseUnit,
                            'purchase_unit_name' => $purchaseUnit,
                            'stock_unit_name' => $stockUnit,
                            'conversion_quantity' => $conversion,
                            'purchase_price' => $price,
                            'minimum_order_quantity' => 1,
                            'is_active' => true,
                        ]
                    );
                }
            }
        });
    }

    private function suppliers(): array
    {
        return [
            [
                'code' => 'DEMO-SUP-KERTAS',
                'name' => 'Distribusi Kertas Nusantara (Dummy)',
                'address' => 'Alamat contoh pemasok kertas',
                'sku_prefix' => 'KRT',
                'goods' => [
                    // Produk kertas memakai rim sebagai satuan stok: satu dus berisi lima rim.
                    ['DEMO-HVS-A4-70', '215000.00', 5, 'dus', 'rim'],
                    ['DEMO-HVS-A4-80', '265000.00', 5, 'dus', 'rim'],
                    ['DEMO-HVS-F4-70', '235000.00', 5, 'dus', 'rim'],
                    ['DEMO-HVS-F4-80', '285000.00', 5, 'dus', 'rim'],
                    ['DEMO-HVS-A3-80', '425000.00', 5, 'dus', 'rim'],
                ],
            ],
            [
                'code' => 'DEMO-SUP-ATK',
                'name' => 'Grosir ATK Pelajar (Dummy)',
                'address' => 'Alamat contoh pemasok alat tulis',
                'sku_prefix' => 'ATK',
                'goods' => [
                    ['DEMO-PULPEN-H', '24000.00', 12, 'kotak', 'buah'],
                    ['DEMO-PULPEN-B', '24000.00', 12, 'kotak', 'buah'],
                    ['DEMO-PENSIL-2B', '24000.00', 12, 'kotak', 'buah'],
                    ['DEMO-PENGHAPUS', '24000.00', 20, 'pak', 'buah'],
                    ['DEMO-TIPEX', '42000.00', 12, 'kotak', 'buah'],
                    ['DEMO-MAP-KERTAS', '60000.00', 50, 'pak', 'buah'],
                    ['DEMO-MAP-PLASTIK', '33600.00', 12, 'pak', 'buah'],
                    ['DEMO-MAP-SNEL', '42000.00', 12, 'pak', 'buah'],
                    ['DEMO-AMP-PUTIH', '90000.00', 100, 'pak', 'buah'],
                    ['DEMO-AMP-COKLAT', '100000.00', 50, 'pak', 'buah'],
                    ['DEMO-BUKU-38', '35000.00', 10, 'pak', 'buah'],
                    ['DEMO-ISI-STAPLES', '20000.00', 10, 'pak', 'kotak'],
                    ['DEMO-BINDER-19', '70000.00', 10, 'pak', 'kotak'],
                    ['DEMO-SELOTIP', '42000.00', 12, 'pak', 'buah'],
                    ['DEMO-LEM-STIK', '60000.00', 12, 'pak', 'buah'],
                ],
            ],
            [
                'code' => 'DEMO-SUP-SERBAGUNA',
                'name' => 'Mitra Perlengkapan Kantor (Dummy)',
                'address' => 'Alamat contoh pemasok perlengkapan kantor',
                'sku_prefix' => 'MPK',
                'goods' => [
                    ['DEMO-HVS-A4-70', '44000.00', 1, 'rim', 'rim'],
                    ['DEMO-HVS-A4-80', '54000.00', 1, 'rim', 'rim'],
                    ['DEMO-HVS-F4-70', '48000.00', 1, 'rim', 'rim'],
                    ['DEMO-HVS-F4-80', '58000.00', 1, 'rim', 'rim'],
                    ['DEMO-HVS-A3-80', '87000.00', 1, 'rim', 'rim'],
                    ['DEMO-PULPEN-H', '25000.00', 12, 'kotak', 'buah'],
                    ['DEMO-PULPEN-B', '25000.00', 12, 'kotak', 'buah'],
                    ['DEMO-MAP-KERTAS', '12500.00', 10, 'pak', 'buah'],
                    ['DEMO-MAP-PLASTIK', '35000.00', 12, 'pak', 'buah'],
                    ['DEMO-BUKU-38', '37000.00', 10, 'pak', 'buah'],
                ],
            ],
        ];
    }
}
