<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_categories', function (Blueprint $table) {
            $table->bigIncrements('transaction_categories_id');
            $table->foreignId('transaction_type_id')->constrained('transaction_type', 'transaction_type_id');
            $table->string('transaction_categories_code', 20)->unique();
            $table->string('transaction_categories_name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_categories');
    }
};
