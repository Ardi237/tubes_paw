<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\AccountType;
use App\Models\SysUser;
use App\Models\TransactionCategory;
use App\Models\TransactionType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $ownerPassword = (string) env('SEED_OWNER_PASSWORD', 'password');
        $karyawanPassword = (string) env('SEED_KARYAWAN_PASSWORD', 'password');
        $initialCashBalance = (string) env('SEED_CASH_BALANCE', '10000000.00');

        if (app()->isProduction() && $ownerPassword === 'password') {
            throw new RuntimeException(
                'SEED_OWNER_PASSWORD wajib diatur ke password yang aman pada environment production.'
            );
        }

        if (app()->isProduction() && $karyawanPassword === 'password') {
            throw new RuntimeException(
                'SEED_KARYAWAN_PASSWORD wajib diatur ke password yang aman pada environment production.'
            );
        }

        if (! is_numeric($initialCashBalance) || (float) $initialCashBalance < 0) {
            throw new RuntimeException('SEED_CASH_BALANCE harus berupa angka nol atau lebih besar.');
        }

        $owner = SysUser::query()->firstOrCreate(
            ['username' => 'owner'],
            [
                'no_telepon' => '080000000000',
                'email' => 'owner@example.com',
                'password' => $ownerPassword,
                'hak_akses' => 'owner',
                'is_active' => true,
            ]
        );

        SysUser::query()->firstOrCreate(
            ['username' => 'karyawan'],
            [
                'no_telepon' => '080000000001',
                'email' => 'karyawan@example.com',
                'password' => $karyawanPassword,
                'hak_akses' => 'karywan',
                'is_active' => true,
            ]
        );

        $cashType = AccountType::query()->firstOrCreate(
            ['account_type_code' => 'CASH'],
            [
                'account_type_name' => 'Kas',
                'is_active' => true,
            ]
        );

        $cashAccount = Account::query()->firstOrCreate(
            ['account_name' => 'Kas Utama'],
            [
                'account_type_id' => $cashType->account_type_id,
                'account_number' => 'CASH-001',
                'user_id' => $owner->user_id,
                'is_active' => true,
            ]
        );

        AccountBalance::query()->firstOrCreate(
            ['account_id' => $cashAccount->account_id],
            ['current_balance' => $initialCashBalance]
        );

        $this->call(QrisAccountSeeder::class);

        $expenseType = TransactionType::query()->firstOrCreate(
            ['transaction_type_code' => 'OUT'],
            [
                'transaction_type_name' => 'Pengeluaran',
                'is_active' => true,
            ]
        );

        TransactionCategory::query()->firstOrCreate(
            ['transaction_categories_code' => 'PURCHASE'],
            [
                'transaction_type_id' => $expenseType->transaction_type_id,
                'transaction_categories_name' => 'Pembelian Barang',
                'is_active' => true,
                'is_system' => true,
            ]
        );

        $incomeType = TransactionType::query()->firstOrCreate(
            ['transaction_type_code' => 'IN'],
            [
                'transaction_type_name' => 'Pemasukan',
                'is_active' => true,
            ]
        );

        TransactionCategory::query()->firstOrCreate(
            ['transaction_categories_code' => 'SALE'],
            [
                'transaction_type_id' => $incomeType->transaction_type_id,
                'transaction_categories_name' => 'Penjualan',
                'is_active' => true,
                'is_system' => true,
            ]
        );

        TransactionCategory::query()->firstOrCreate(
            ['transaction_categories_code' => 'REVERSAL_IN'],
            [
                'transaction_type_id' => $incomeType->transaction_type_id,
                'transaction_categories_name' => 'Pembalikan Pengeluaran',
                'is_active' => true,
                'is_system' => true,
            ]
        );

        TransactionCategory::query()->firstOrCreate(
            ['transaction_categories_code' => 'REVERSAL_OUT'],
            [
                'transaction_type_id' => $expenseType->transaction_type_id,
                'transaction_categories_name' => 'Pembalikan Pemasukan',
                'is_active' => true,
                'is_system' => true,
            ]
        );
    }
}
