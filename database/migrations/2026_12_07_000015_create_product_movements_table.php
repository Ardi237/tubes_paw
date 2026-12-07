<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_movements', function (Blueprint $table) {
            $table->bigIncrements('product_movement_id');
            $table->foreignId('goods_id')->constrained('goods', 'goods_id');
            $table->enum('source_type', ['SALE', 'PURCHASE', 'ADJUSTMENT']);
            $table->integer('stock_before');
            $table->integer('stock_in')->default(0);
            $table->integer('stock_out')->default(0);
            $table->integer('stock_after');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_movements');
    }
};
