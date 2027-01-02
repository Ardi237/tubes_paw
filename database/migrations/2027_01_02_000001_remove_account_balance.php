<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// REV-12: saldo akun tidak disimpan lagi, dan transaksi tidak wajib merujuk akun.
// Data lama (akun, penjualan, pembelian, transaksi) tidak diubah.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('account_balance');
        Schema::table('transaction_details', function (Blueprint $table): void {
            $table->dropColumn(['balance_before', 'balance_after']);
            $table->unsignedBigInteger('account_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // account_id hanya bisa dikembalikan menjadi wajib jika belum ada transaksi tanpa akun.
        if (! DB::table('transaction_details')->whereNull('account_id')->exists()) {
            Schema::table('transaction_details', function (Blueprint $table): void {
                $table->unsignedBigInteger('account_id')->nullable(false)->change();
            });
        }
        Schema::table('transaction_details', function (Blueprint $table): void {
            $table->decimal('balance_before', 16, 2)->default(0);
            $table->decimal('balance_after', 16, 2)->default(0);
        });
        Schema::create('account_balance', function (Blueprint $table): void {
            $table->bigIncrements('account_balance_id');
            $table->foreignId('account_id')->unique()->constrained('account', 'account_id');
            $table->decimal('current_balance', 16, 2)->default(0);
            $table->timestamps();
        });
        foreach (DB::table('account')->pluck('account_id') as $accountId) {
            $details = DB::table('transaction_details')->where('account_id', $accountId);
            DB::table('account_balance')->insert([
                'account_id' => $accountId,
                'current_balance' => (clone $details)->sum('money_in') - (clone $details)->sum('money_out'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
