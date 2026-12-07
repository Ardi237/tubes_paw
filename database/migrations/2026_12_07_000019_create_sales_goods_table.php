<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_goods', function (Blueprint $table) {
            $table->foreignId('sales_detail_id')->primary();
            $table->foreign('sales_detail_id')->references('sales_detail_id')->on('sales_detail');
            $table->foreignId('goods_id')->constrained('goods', 'goods_id');
            $table->decimal('unit_cost', 15, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_goods');
    }
};
