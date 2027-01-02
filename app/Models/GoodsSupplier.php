<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsSupplier extends Model
{
    protected $table = 'goods_suppliers';

    protected $primaryKey = 'goods_supplier_id';

    protected $fillable = [
        'goods_id',
        'supplier_id',
        'supplier_product_code',
        'supplier_product_name',
        'purchase_unit_name',
        'stock_unit_name',
        'conversion_quantity',
        'purchase_price',
        'minimum_order_quantity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function good(): BelongsTo
    {
        return $this->belongsTo(Good::class, 'goods_id', 'goods_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }
}
