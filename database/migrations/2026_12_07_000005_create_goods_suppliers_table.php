<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_suppliers', function (Blueprint $table) {
            $table->bigIncrements('goods_supplier_id');
            $table->foreignId('goods_id')->constrained('goods', 'goods_id');
            $table->foreignId('supplier_id')->constrained('suppliers', 'supplier_id');
            $table->string('supplier_product_code', 50)->nullable();
            $table->string('supplier_product_name', 150)->nullable();
            $table->integer('conversion_quantity')->default(1);
            $table->decimal('purchase_price', 15, 2);
            $table->integer('minimum_order_quantity')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['goods_id', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_suppliers');
    }
};
