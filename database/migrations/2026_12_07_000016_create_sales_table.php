<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->bigIncrements('sales_id');
            $table->foreignId('transaction_id')->unique()->constrained('transactions', 'transaction_id');
            $table->foreignId('user_id')->constrained('sys_user', 'user_id');
            $table->string('sales_number', 50)->unique();
            $table->dateTime('sales_date');
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
