<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditProductLinks extends Command
{
    protected $signature = 'products:audit-links';

    protected $description = 'Periksa pengaitan produk, barang, jasa, dan supplier tanpa mengubah data';

    public function handle(): int
    {
        $checks = [
            'Produk terhubung ke beberapa barang' => DB::table('goods')->whereNotNull('product_id')
                ->selectRaw('product_id AS id')->groupBy('product_id')->havingRaw('COUNT(*) > 1'),
            'Produk terhubung ke beberapa jasa' => DB::table('services')
                ->selectRaw('product_id AS id')->groupBy('product_id')->havingRaw('COUNT(*) > 1'),
            'Barang terhubung ke produk hilang/jenis salah' => DB::table('goods as g')
                ->leftJoin('product as p', 'p.product_id', '=', 'g.product_id')
                ->whereNotNull('g.product_id')
                ->where(fn ($q) => $q->whereNull('p.product_id')->orWhere('p.product_type', '!=', 'goods'))
                ->select('g.goods_id as id'),
            'Jasa terhubung ke produk hilang/jenis salah' => DB::table('services as s')
                ->leftJoin('product as p', 'p.product_id', '=', 's.product_id')
                ->where(fn ($q) => $q->whereNull('p.product_id')->orWhere('p.product_type', '!=', 'service'))
                ->select('s.services_id as id'),
            'Produk barang tanpa data barang' => DB::table('product as p')->where('product_type', 'goods')
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('goods as g')->whereColumn('g.product_id', 'p.product_id'))
                ->select('p.product_id as id'),
            'Produk jasa tanpa data jasa' => DB::table('product as p')->where('product_type', 'service')
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('services as s')->whereColumn('s.product_id', 'p.product_id'))
                ->select('p.product_id as id'),
            'Relasi barang-supplier hilang' => DB::table('goods_suppliers as gs')
                ->leftJoin('goods as g', 'g.goods_id', '=', 'gs.goods_id')
                ->leftJoin('suppliers as s', 's.supplier_id', '=', 'gs.supplier_id')
                ->where(fn ($q) => $q->whereNull('g.goods_id')->orWhereNull('s.supplier_id'))
                ->select('gs.goods_supplier_id as id'),
            'Relasi barang-supplier ganda' => DB::table('goods_suppliers')
                ->selectRaw('MIN(goods_supplier_id) AS id')->groupBy('goods_id', 'supplier_id')->havingRaw('COUNT(*) > 1'),
            'Harga/konversi/minimum order tidak valid' => DB::table('goods_suppliers')
                ->where(fn ($q) => $q->where('conversion_quantity', '<', 1)->orWhere('minimum_order_quantity', '<', 1)->orWhere('purchase_price', '<', 0))
                ->select('goods_supplier_id as id'),
            'Stok/modal/minimum stok negatif' => DB::table('goods')
                ->where(fn ($q) => $q->where('stock_quantity', '<', 0)->orWhere('average_cost', '<', 0)->orWhere('minimum_stock', '<', 0))
                ->select('goods_id as id'),
        ];
        $rows = [];
        $invalid = false;

        foreach ($checks as $label => $query) {
            $count = DB::query()->fromSub(clone $query, 'issues')->count();
            $ids = $query->limit(10)->pluck('id')->implode(', ');
            $rows[] = [$label, $count, $ids ?: '-'];
            $invalid = $invalid || $count > 0;
        }

        $this->table(['Pemeriksaan', 'Jumlah', 'Contoh ID (maks. 10)'], $rows);
        $unlinkedGoods = DB::table('goods')->whereNull('product_id')->count();
        $this->info("Barang belum terhubung ke produk: {$unlinkedGoods} (dapat dihubungkan lewat Tambah Produk jika aktif).");

        if ($invalid) {
            $this->error('Ada data yang perlu diperiksa. Perintah ini tidak mengubah data.');

            return self::FAILURE;
        }

        $this->info('Pengaitan produk dan supplier valid.');

        return self::SUCCESS;
    }
}
