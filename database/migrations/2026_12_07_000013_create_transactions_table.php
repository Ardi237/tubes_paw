<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->bigIncrements('transaction_id');
            $table->string('transaction_number', 50)->unique();
            $table->foreignId('transaction_type_id')->constrained('transaction_type', 'transaction_type_id');
            $table->foreignId('transaction_categories_id')->constrained('transaction_categories', 'transaction_categories_id');
            $table->dateTime('transaction_date');
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
