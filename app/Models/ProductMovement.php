<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductMovement extends Model
{
    protected $table = 'product_movements';

    protected $primaryKey = 'product_movement_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'goods_id',
        'source_type',
        'stock_before',
        'stock_in',
        'stock_out',
        'stock_after',
    ];

    public function good(): BelongsTo
    {
        return $this->belongsTo(Good::class, 'goods_id', 'goods_id');
    }

    public function saleMovement(): HasOne
    {
        return $this->hasOne(SaleMovement::class, 'product_movement_id', 'product_movement_id');
    }

    public function purchaseMovement(): HasOne
    {
        return $this->hasOne(PurchaseMovement::class, 'product_movement_id', 'product_movement_id');
    }
}
