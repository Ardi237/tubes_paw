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

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $owner = SysUser::query()->updateOrCreate(
            ['username' => 'owner'],
            [
                'no_telepon' => '080000000000',
                'email' => 'owner@example.com',
                'password' => 'password',
                'hak_akses' => 'owner',
                'is_active' => true,
            ]
        );

        $cashType = AccountType::query()->updateOrCreate(
            ['account_type_code' => 'CASH'],
            [
                'account_type_name' => 'Kas',
                'is_active' => true,
            ]
        );

        $cashAccount = Account::query()->updateOrCreate(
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
            ['current_balance' => 0]
        );

        $expenseType = TransactionType::query()->updateOrCreate(
            ['transaction_type_code' => 'OUT'],
            [
                'transaction_type_name' => 'Pengeluaran',
                'is_active' => true,
            ]
        );

        TransactionCategory::query()->updateOrCreate(
            ['transaction_categories_code' => 'PURCHASE'],
            [
                'transaction_type_id' => $expenseType->transaction_type_id,
                'transaction_categories_name' => 'Pembelian Barang',
                'is_active' => true,
            ]
        );
    }
}
