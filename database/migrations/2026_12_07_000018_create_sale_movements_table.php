<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_movements', function (Blueprint $table) {
            $table->foreignId('product_movement_id')->primary();
            $table->foreign('product_movement_id')->references('product_movement_id')->on('product_movements');
            $table->foreignId('sales_detail_id')->constrained('sales_detail', 'sales_detail_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_movements');
    }
};
