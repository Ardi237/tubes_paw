<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreProfile extends Model
{
    public const MAIN_STORE_KEY = 'main';

    public const DEFAULT_NAME = 'Yunus Fotocopy';

    public const DEFAULT_ADDRESS = 'Jl. Payakumbuh, RT 05/RW 06, Menteng Atas, Setiabudi, Jakarta Selatan 12960';

    protected $primaryKey = 'store_profile_id';

    protected $fillable = [
        'store_key',
        'name',
        'address',
    ];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'store_profile_id', 'store_profile_id');
    }
}
