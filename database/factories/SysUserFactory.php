<?php

namespace Database\Factories;

use App\Models\SysUser;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<SysUser>
 */
class SysUserFactory extends Factory
{
    protected $model = SysUser::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'no_telepon' => fake()->numerify('08##########'),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'hak_akses' => 'karywan',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }
}
