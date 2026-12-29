<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\AccountType;
use App\Models\SysUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class QrisAccountSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $type = AccountType::query()->firstOrCreate(
                ['account_type_code' => 'QRIS'],
                ['account_type_name' => 'QRIS', 'is_active' => true]
            );

            $account = Account::query()->where('account_name', 'QRIS Toko')->first();
            if ($account && $account->account_type_id !== $type->account_type_id) {
                throw new RuntimeException('Nama akun QRIS Toko sudah dipakai oleh jenis akun lain.');
            }

            $account ??= Account::query()->create([
                'account_type_id' => $type->account_type_id,
                'account_name' => 'QRIS Toko',
                'user_id' => SysUser::query()->where('username', 'owner')->value('user_id'),
                'is_active' => true,
            ]);

            AccountBalance::query()->firstOrCreate(
                ['account_id' => $account->account_id],
                ['current_balance' => '0.00']
            );
        });
    }
}
