<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_movements', function (Blueprint $table) {

            $table->foreignId('product_movement_id')
                ->primary()
                ->constrained('product_movements', 'product_movement_id');

            $table->foreignId('purchase_detail_id')
                ->constrained('purchase_details', 'purchase_detail_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_movements');
    }
};
