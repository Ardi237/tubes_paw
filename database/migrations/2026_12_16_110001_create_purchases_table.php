<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {

            $table->bigIncrements('purchase_id');

            $table->foreignId('supplier_id')
                ->constrained('suppliers', 'supplier_id');

            $table->foreignId('user_id')
                ->constrained('sys_user', 'user_id');

            // Diisi ketika transaction engine memposting pembelian.
            $table->foreignId('transaction_id')
                ->nullable()
                ->unique()
                ->constrained('transactions', 'transaction_id')
                ->nullOnDelete();

            $table->string('purchase_number', 50)->unique();

            $table->dateTime('purchase_date');

            $table->string('status', 20)->default('draft');

            $table->decimal('total_amount', 15, 2)->default(0);

            $table->text('notes')->nullable();

            $table->timestamp('submitted_at')->nullable();

            $table->timestamp('posted_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
