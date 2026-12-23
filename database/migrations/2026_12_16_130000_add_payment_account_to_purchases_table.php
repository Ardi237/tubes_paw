<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table): void {
            $table->foreignId('payment_account_id')
                ->nullable()
                ->after('user_id')
                ->constrained('account', 'account_id');
        });

        Schema::table('purchase_movements', function (Blueprint $table): void {
            $table->unique('purchase_detail_id', 'purchase_movement_detail_unique');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_movements', function (Blueprint $table): void {
            $table->dropUnique('purchase_movement_detail_unique');
        });

        Schema::table('purchases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_account_id');
        });
    }
};
