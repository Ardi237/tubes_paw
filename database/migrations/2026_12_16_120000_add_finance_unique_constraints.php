<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_type', function (Blueprint $table): void {
            $table->unique('account_type_code', 'account_type_code_unique');
            $table->unique('account_type_name', 'account_type_name_unique');
        });

        Schema::table('account', function (Blueprint $table): void {
            $table->unique('account_name', 'account_name_unique');
            $table->unique('account_number', 'account_number_unique');
        });

        Schema::table('transaction_type', function (Blueprint $table): void {
            $table->unique('transaction_type_code', 'transaction_type_code_unique');
            $table->unique('transaction_type_name', 'transaction_type_name_unique');
        });

        Schema::table('transaction_categories', function (Blueprint $table): void {
            $table->unique(
                ['transaction_type_id', 'transaction_categories_name'],
                'transaction_category_type_name_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('transaction_categories', function (Blueprint $table): void {
            $table->dropUnique('transaction_category_type_name_unique');
        });

        Schema::table('transaction_type', function (Blueprint $table): void {
            $table->dropUnique('transaction_type_code_unique');
            $table->dropUnique('transaction_type_name_unique');
        });

        Schema::table('account', function (Blueprint $table): void {
            $table->dropUnique('account_name_unique');
            $table->dropUnique('account_number_unique');
        });

        Schema::table('account_type', function (Blueprint $table): void {
            $table->dropUnique('account_type_code_unique');
            $table->dropUnique('account_type_name_unique');
        });
    }
};
