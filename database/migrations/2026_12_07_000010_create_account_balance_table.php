<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_balance', function (Blueprint $table) {
            $table->bigIncrements('account_balance_id');
            $table->foreignId('account_id')->unique()->constrained('account', 'account_id');
            $table->decimal('current_balance', 16, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_balance');
    }
};
