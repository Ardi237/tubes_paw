<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_details', function (Blueprint $table) {
            $table->bigIncrements('transaction_detail_id');
            $table->foreignId('transaction_id')->constrained('transactions', 'transaction_id');
            $table->foreignId('account_id')->constrained('account', 'account_id');
            $table->decimal('balance_before', 16, 2);
            $table->decimal('money_in', 16, 2)->default(0);
            $table->decimal('money_out', 16, 2)->default(0);
            $table->decimal('balance_after', 16, 2);
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_details');
    }
};
