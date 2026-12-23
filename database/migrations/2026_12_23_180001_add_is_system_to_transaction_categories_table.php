<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_categories', function (Blueprint $table): void {
            $table->boolean('is_system')->default(false)->after('is_active');
        });

        DB::table('transaction_categories')
            ->whereIn('transaction_categories_code', ['PURCHASE', 'SALE'])
            ->update(['is_system' => true]);
    }

    public function down(): void
    {
        Schema::table('transaction_categories', function (Blueprint $table): void {
            $table->dropColumn('is_system');
        });
    }
};
