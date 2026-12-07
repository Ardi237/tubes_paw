<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $table = 'product';

    protected $primaryKey = 'product_id';

    protected $fillable = [
        'product_code',
        'product_name',
        'description',
        'selling_price',
        'product_type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function goods(): HasMany
    {
        return $this->hasMany(Good::class, 'product_id', 'product_id');
    }

    public function service(): HasOne
    {
        return $this->hasOne(Service::class, 'product_id', 'product_id');
    }
}
