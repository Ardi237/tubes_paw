<?php

namespace Database\Seeders;

use App\Models\SysUser;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        SysUser::factory()->create([
            'username' => 'owner',
            'no_telepon' => '080000000000',
            'email' => 'owner@example.com',
            'password' => 'password',
            'hak_akses' => 'owner',
        ]);
    }
}
