<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PhotocopyDemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Katalog demo hanya boleh diisi pada lingkungan non-production.');
        }

        DB::transaction(function (): void {
            foreach ($this->services() as $definition) {
                $product = Product::query()->firstOrCreate(
                    ['product_code' => $definition['code']],
                    [
                        'product_name' => $definition['name'],
                        'description' => 'DATA DEMO. Harga sementara; periksa tarif dan kemampuan alat sebelum digunakan.',
                        'selling_price' => reset($definition['variants']),
                        'product_type' => 'service',
                        'is_active' => true,
                    ]
                );
                if ($product->product_type !== 'service') {
                    throw new RuntimeException("Kode {$definition['code']} sudah dipakai barang.");
                }

                $service = $product->service()->firstOrCreate(
                    ['product_id' => $product->product_id],
                    ['unit_name' => $definition['unit'], 'is_active' => true]
                );
                foreach ($definition['variants'] as $name => $price) {
                    $service->serviceVariants()->firstOrCreate(
                        ['variant_name' => $name],
                        ['selling_price' => $price, 'is_active' => true]
                    );
                }
            }

            foreach ($this->goods() as [$code, $name, $price]) {
                $product = Product::query()->firstOrCreate(
                    ['product_code' => $code],
                    [
                        'product_name' => $name,
                        'description' => 'DATA DEMO. Harga sementara; stok diisi melalui pembelian.',
                        'selling_price' => $price,
                        'product_type' => 'goods',
                        'is_active' => true,
                    ]
                );
                if ($product->product_type !== 'goods') {
                    throw new RuntimeException("Kode $code sudah dipakai jasa.");
                }

                $product->goods()->firstOrCreate(
                    ['product_id' => $product->product_id],
                    [
                        'stock_quantity' => 0,
                        'average_cost' => '0.00',
                        'minimum_stock' => 0,
                        'is_active' => true,
                    ]
                );
            }
        });
    }

    private function services(): array
    {
        return [
            [
                'code' => 'DEMO-FC-BW', 'name' => 'Fotokopi Hitam Putih', 'unit' => 'lembar',
                'variants' => [
                    'HVS A4 - 1 sisi' => '500.00', 'HVS A4 - 2 sisi' => '1000.00',
                    'HVS F4 - 1 sisi' => '500.00', 'HVS F4 - 2 sisi' => '1000.00',
                    'HVS A3 - 1 sisi' => '1500.00', 'HVS A3 - 2 sisi' => '3000.00',
                ],
            ],
            [
                'code' => 'DEMO-FC-COLOR', 'name' => 'Fotokopi Warna', 'unit' => 'lembar',
                'variants' => [
                    'HVS A4 - 1 sisi' => '2500.00', 'HVS A4 - 2 sisi' => '5000.00',
                    'HVS F4 - 1 sisi' => '3000.00', 'HVS F4 - 2 sisi' => '6000.00',
                    'HVS A3 - 1 sisi' => '5000.00', 'HVS A3 - 2 sisi' => '10000.00',
                ],
            ],
            [
                'code' => 'DEMO-PR-BW', 'name' => 'Print Dokumen Hitam Putih', 'unit' => 'lembar',
                'variants' => [
                    'HVS A4 - 1 sisi' => '2000.00', 'HVS A4 - 2 sisi' => '4000.00',
                    'HVS F4 - 1 sisi' => '2500.00', 'HVS F4 - 2 sisi' => '5000.00',
                    'HVS A3 - 1 sisi' => '4000.00', 'HVS A3 - 2 sisi' => '8000.00',
                ],
            ],
            [
                'code' => 'DEMO-PR-COLOR', 'name' => 'Print Dokumen Warna', 'unit' => 'lembar',
                'variants' => [
                    'HVS A4 - 1 sisi' => '4000.00', 'HVS A4 - 2 sisi' => '8000.00',
                    'HVS F4 - 1 sisi' => '4500.00', 'HVS F4 - 2 sisi' => '9000.00',
                    'HVS A3 - 1 sisi' => '8000.00', 'HVS A3 - 2 sisi' => '16000.00',
                ],
            ],
            [
                'code' => 'DEMO-SCAN', 'name' => 'Scan Dokumen', 'unit' => 'sisi',
                'variants' => [
                    'A4' => '1000.00', 'F4' => '1000.00', 'A3' => '2000.00',
                ],
            ],
            [
                'code' => 'DEMO-LAM', 'name' => 'Laminating Kaku', 'unit' => 'dokumen',
                'variants' => [
                    'KTP / kartu identitas' => '3000.00', 'A5' => '4000.00',
                    'A4' => '5000.00', 'F4' => '6000.00', 'A3' => '10000.00',
                ],
            ],
            [
                'code' => 'DEMO-JILID', 'name' => 'Jilid Dokumen', 'unit' => 'berkas',
                'variants' => [
                    'Staples A4' => '2000.00', 'Staples F4' => '2000.00',
                    'Lakban + mika A4' => '15000.00', 'Lakban + mika F4' => '16000.00',
                    'Spiral plastik A4 tanpa mika' => '5000.00', 'Spiral plastik F4 tanpa mika' => '6000.00',
                    'Spiral plastik A4 + mika' => '12000.00', 'Spiral plastik F4 + mika' => '14000.00',
                    'Spiral kawat A4 tanpa mika' => '6000.00', 'Spiral kawat F4 tanpa mika' => '7000.00',
                    'Spiral kawat A4 + mika' => '15000.00', 'Spiral kawat F4 + mika' => '17000.00',
                ],
            ],
            [
                'code' => 'DEMO-PASFOTO', 'name' => 'Cetak Pas Foto', 'unit' => 'set',
                'variants' => [
                    '2 x 3 cm - 4 buah' => '8000.00',
                    '3 x 4 cm - 4 buah' => '10000.00',
                    '4 x 6 cm - 4 buah' => '12000.00',
                ],
            ],
        ];
    }

    private function goods(): array
    {
        return [
            ['DEMO-HVS-A4-70', 'Kertas HVS A4 70 gsm (rim)', '50000.00'],
            ['DEMO-HVS-A4-80', 'Kertas HVS A4 80 gsm (rim)', '60000.00'],
            ['DEMO-HVS-F4-70', 'Kertas HVS F4 70 gsm (rim)', '55000.00'],
            ['DEMO-HVS-F4-80', 'Kertas HVS F4 80 gsm (rim)', '65000.00'],
            ['DEMO-HVS-A3-80', 'Kertas HVS A3 80 gsm (rim)', '100000.00'],
            ['DEMO-PULPEN-H', 'Pulpen Hitam', '3000.00'],
            ['DEMO-PULPEN-B', 'Pulpen Biru', '3000.00'],
            ['DEMO-PENSIL-2B', 'Pensil 2B', '3000.00'],
            ['DEMO-PENGHAPUS', 'Penghapus Pensil', '2000.00'],
            ['DEMO-TIPEX', 'Correction Pen', '5000.00'],
            ['DEMO-MAP-KERTAS', 'Map Kertas F4', '2000.00'],
            ['DEMO-MAP-PLASTIK', 'Map Plastik F4', '4000.00'],
            ['DEMO-MAP-SNEL', 'Map Snelhecter F4', '5000.00'],
            ['DEMO-AMP-PUTIH', 'Amplop Putih Panjang', '1500.00'],
            ['DEMO-AMP-COKLAT', 'Amplop Cokelat F4', '3000.00'],
            ['DEMO-BUKU-38', 'Buku Tulis 38 Lembar', '5000.00'],
            ['DEMO-ISI-STAPLES', 'Isi Staples No. 10', '3000.00'],
            ['DEMO-BINDER-19', 'Binder Clip 19 mm (kotak)', '10000.00'],
            ['DEMO-SELOTIP', 'Selotip Bening Kecil', '5000.00'],
            ['DEMO-LEM-STIK', 'Lem Stik', '7000.00'],
        ];
    }
}
