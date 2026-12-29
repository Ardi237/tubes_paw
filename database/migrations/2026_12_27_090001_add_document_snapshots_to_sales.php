<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->foreignId('store_profile_id')->nullable()
                ->constrained('store_profiles', 'store_profile_id');
            $table->string('invoice_number', 50)->nullable()->unique();
            $table->dateTime('invoice_issued_at')->nullable();
            $table->string('receipt_number', 50)->nullable()->unique();
            $table->dateTime('receipt_issued_at')->nullable();
            $table->string('store_name_snapshot', 120)->nullable();
            $table->text('store_address_snapshot')->nullable();
        });

        Schema::table('sales_detail', function (Blueprint $table): void {
            // Existing unit_price already preserves the selling price.
            $table->string('item_name_snapshot', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sales_detail', function (Blueprint $table): void {
            $table->dropColumn('item_name_snapshot');
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropUnique('sales_invoice_number_unique');
            $table->dropUnique('sales_receipt_number_unique');
            $table->dropConstrainedForeignId('store_profile_id');
            $table->dropColumn([
                'invoice_number',
                'invoice_issued_at',
                'receipt_number',
                'receipt_issued_at',
                'store_name_snapshot',
                'store_address_snapshot',
            ]);
        });
    }
};
