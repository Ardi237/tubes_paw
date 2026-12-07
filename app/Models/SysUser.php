<?php

namespace App\Models;

use Database\Factories\SysUserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class SysUser extends Authenticatable
{
    /** @use HasFactory<SysUserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'sys_user';

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'username',
        'no_telepon',
        'email',
        'password',
        'hak_akses',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class, 'user_id', 'user_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'user_id', 'user_id');
    }
}
