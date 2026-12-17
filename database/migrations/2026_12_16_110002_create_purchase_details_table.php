<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_details', function (Blueprint $table) {

            $table->bigIncrements('purchase_detail_id');

            $table->foreignId('purchase_id')
                ->constrained('purchases', 'purchase_id')
                ->cascadeOnDelete();

            $table->foreignId('goods_id')
                ->constrained('goods', 'goods_id');

            $table->foreignId('goods_supplier_id')
                ->nullable()
                ->constrained('goods_suppliers', 'goods_supplier_id')
                ->nullOnDelete();

            // Jumlah dalam satuan pembelian supplier.
            $table->integer('quantity');

            // Snapshot konversi ketika pembelian dibuat.
            $table->integer('conversion_quantity')->default(1);

            $table->decimal('purchase_price', 15, 2);

            $table->decimal('subtotal', 15, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_details');
    }
};
