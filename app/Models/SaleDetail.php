<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SaleDetail extends Model
{
    protected $table = 'sales_detail';

    protected $primaryKey = 'sales_detail_id';

    protected $fillable = [
        'sales_id',
        'quantity',
        'unit_price',
        'discount_amount',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sales_id', 'sales_id');
    }

    public function saleGood(): HasOne
    {
        return $this->hasOne(SaleGood::class, 'sales_detail_id', 'sales_detail_id');
    }

    public function saleService(): HasOne
    {
        return $this->hasOne(SaleService::class, 'sales_detail_id', 'sales_detail_id');
    }

    public function saleMovements(): HasMany
    {
        return $this->hasMany(SaleMovement::class, 'sales_detail_id', 'sales_detail_id');
    }
}
