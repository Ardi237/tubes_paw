<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('goods')->select('product_id')->whereNotNull('product_id')
            ->groupBy('product_id')->havingRaw('COUNT(*) > 1')->exists();
        $invalidGoods = DB::table('goods as g')
            ->leftJoin('product as p', 'p.product_id', '=', 'g.product_id')
            ->whereNotNull('g.product_id')
            ->where(fn ($query) => $query->whereNull('p.product_id')->orWhere('p.product_type', '!=', 'goods'))
            ->exists();
        $invalidServices = DB::table('services as s')
            ->leftJoin('product as p', 'p.product_id', '=', 's.product_id')
            ->where(fn ($query) => $query->whereNull('p.product_id')->orWhere('p.product_type', '!=', 'service'))
            ->exists();

        if ($duplicates || $invalidGoods || $invalidServices) {
            throw new RuntimeException('Pengaitan produk belum valid. Jalankan php artisan products:audit-links dan periksa data sebelum migrasi.');
        }

        Schema::table('goods', function (Blueprint $table) {
            $table->unique('product_id', 'goods_product_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('goods', function (Blueprint $table) {
            $table->dropUnique('goods_product_id_unique');
        });
    }
};
