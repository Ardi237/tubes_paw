<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Good extends Model
{
    protected $table = 'goods';

    protected $primaryKey = 'goods_id';

    protected $fillable = [
        'product_id',
        'stock_quantity',
        'average_cost',
        'minimum_stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'average_cost' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function goodsSuppliers(): HasMany
    {
        return $this->hasMany(GoodsSupplier::class, 'goods_id', 'goods_id');
    }

    public function productMovements(): HasMany
    {
        return $this->hasMany(ProductMovement::class, 'goods_id', 'goods_id');
    }

    public function saleGoods(): HasMany
    {
        return $this->hasMany(SaleGood::class, 'goods_id', 'goods_id');
    }
}
