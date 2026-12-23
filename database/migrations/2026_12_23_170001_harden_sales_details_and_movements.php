<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_goods', function (Blueprint $table): void {
            $table->decimal('unit_cost', 15, 2)->nullable()->change();
        });

        Schema::table('sale_movements', function (Blueprint $table): void {
            $table->unique('sales_detail_id', 'sale_movements_sales_detail_unique');
        });

        Schema::table('product_movements', function (Blueprint $table): void {
            $table->index(
                ['goods_id', 'created_at'],
                'product_movements_goods_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('product_movements', function (Blueprint $table): void {
            $table->dropIndex('product_movements_goods_created_index');
        });

        Schema::table('sale_movements', function (Blueprint $table): void {
            $table->dropUnique('sale_movements_sales_detail_unique');
        });

        Schema::table('sales_goods', function (Blueprint $table): void {
            $table->decimal('unit_cost', 15, 2)->nullable(false)->change();
        });
    }
};
