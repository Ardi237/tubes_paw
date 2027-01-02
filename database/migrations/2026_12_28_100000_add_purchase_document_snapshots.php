<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goods_suppliers', function (Blueprint $table): void {
            $table->string('purchase_unit_name', 30)->nullable();
            $table->string('stock_unit_name', 30)->nullable();
        });

        Schema::table('purchases', function (Blueprint $table): void {
            $table->string('po_number', 50)->nullable()->unique();
            $table->dateTime('po_issued_at')->nullable();
            $table->string('purchase_group_number', 50)->nullable()->index();
            $table->string('supplier_code_snapshot', 30)->nullable();
            $table->string('supplier_name_snapshot', 100)->nullable();
            $table->text('supplier_address_snapshot')->nullable();
            $table->string('supplier_phone_snapshot', 20)->nullable();
            $table->string('store_name_snapshot', 120)->nullable();
            $table->text('store_address_snapshot')->nullable();
            $table->string('created_by_name_snapshot', 100)->nullable();
            $table->string('payment_account_name_snapshot', 100)->nullable();
            $table->dateTime('document_snapshotted_at')->nullable();
            $table->string('document_snapshot_source', 20)->nullable();
        });

        Schema::table('purchase_details', function (Blueprint $table): void {
            $table->string('product_code_snapshot', 20)->nullable();
            $table->string('item_name_snapshot', 255)->nullable();
            $table->string('supplier_product_code_snapshot', 50)->nullable();
            $table->string('supplier_product_name_snapshot', 150)->nullable();
            $table->string('purchase_unit_name_snapshot', 30)->nullable();
            $table->string('stock_unit_name_snapshot', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_details', function (Blueprint $table): void {
            $table->dropColumn([
                'product_code_snapshot', 'item_name_snapshot', 'supplier_product_code_snapshot',
                'supplier_product_name_snapshot', 'purchase_unit_name_snapshot', 'stock_unit_name_snapshot',
            ]);
        });

        Schema::table('purchases', function (Blueprint $table): void {
            $table->dropUnique('purchases_po_number_unique');
            $table->dropIndex('purchases_purchase_group_number_index');
            $table->dropColumn([
                'po_number', 'po_issued_at', 'purchase_group_number',
                'supplier_code_snapshot', 'supplier_name_snapshot', 'supplier_address_snapshot',
                'supplier_phone_snapshot', 'store_name_snapshot', 'store_address_snapshot',
                'created_by_name_snapshot', 'payment_account_name_snapshot',
                'document_snapshotted_at', 'document_snapshot_source',
            ]);
        });

        Schema::table('goods_suppliers', function (Blueprint $table): void {
            $table->dropColumn(['purchase_unit_name', 'stock_unit_name']);
        });
    }
};
