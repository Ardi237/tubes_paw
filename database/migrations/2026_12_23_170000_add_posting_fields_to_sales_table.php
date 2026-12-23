<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->foreignId('transaction_id')->nullable()->change();
            $table->foreignId('payment_account_id')
                ->nullable()
                ->after('transaction_id')
                ->constrained('account', 'account_id');
            $table->enum('status', ['draft', 'submitted', 'posted', 'cancelled'])
                ->default('draft')
                ->after('sales_date');
            $table->decimal('total_amount', 15, 2)
                ->default(0)
                ->after('status');
            $table->timestamp('submitted_at')->nullable()->after('description');
            $table->timestamp('posted_at')->nullable()->after('submitted_at');
            $table->index(['status', 'sales_date'], 'sales_status_date_index');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropIndex('sales_status_date_index');
            $table->dropConstrainedForeignId('payment_account_id');
            $table->dropColumn([
                'status',
                'total_amount',
                'submitted_at',
                'posted_at',
            ]);
            $table->foreignId('transaction_id')->nullable(false)->change();
        });
    }
};
