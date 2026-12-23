<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->foreignId('created_by_user_id')
                ->nullable()
                ->after('transaction_categories_id')
                ->constrained('sys_user', 'user_id');
            $table->string('source_type', 20)
                ->default('manual')
                ->after('created_by_user_id');
            $table->index(['source_type', 'transaction_date'], 'transactions_source_date_index');
        });

        DB::table('transactions')
            ->whereIn('transaction_id', DB::table('sales')->select('transaction_id')->whereNotNull('transaction_id'))
            ->update(['source_type' => 'sale']);

        DB::table('transactions')
            ->whereIn('transaction_id', DB::table('purchases')->select('transaction_id')->whereNotNull('transaction_id'))
            ->update(['source_type' => 'purchase']);
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex('transactions_source_date_index');
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn('source_type');
        });
    }
};
