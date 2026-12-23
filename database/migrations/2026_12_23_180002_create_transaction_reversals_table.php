<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_reversals', function (Blueprint $table): void {
            $table->bigIncrements('transaction_reversal_id');
            $table->foreignId('original_transaction_id')
                ->unique()
                ->constrained('transactions', 'transaction_id');
            $table->foreignId('reversal_transaction_id')
                ->unique()
                ->constrained('transactions', 'transaction_id');
            $table->foreignId('performed_by_user_id')
                ->constrained('sys_user', 'user_id');
            $table->text('reason');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_reversals');
    }
};
