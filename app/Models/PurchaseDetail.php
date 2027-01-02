<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseDetail extends Model
{
    protected $table = 'purchase_details';

    protected $primaryKey = 'purchase_detail_id';

    protected $fillable = [
        'purchase_id',
        'goods_id',
        'goods_supplier_id',
        'quantity',
        'conversion_quantity',
        'purchase_price',
        'subtotal',
        'product_code_snapshot',
        'item_name_snapshot',
        'supplier_product_code_snapshot',
        'supplier_product_name_snapshot',
        'purchase_unit_name_snapshot',
        'stock_unit_name_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(
            Purchase::class,
            'purchase_id',
            'purchase_id'
        );
    }

    public function good(): BelongsTo
    {
        return $this->belongsTo(
            Good::class,
            'goods_id',
            'goods_id'
        );
    }

    public function goodsSupplier(): BelongsTo
    {
        return $this->belongsTo(
            GoodsSupplier::class,
            'goods_supplier_id',
            'goods_supplier_id'
        );
    }

    public function purchaseMovement(): HasOne
    {
        return $this->hasOne(
            PurchaseMovement::class,
            'purchase_detail_id',
            'purchase_detail_id'
        );
    }
}
