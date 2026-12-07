<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleGood extends Model
{
    protected $table = 'sales_goods';

    protected $primaryKey = 'sales_detail_id';

    public $timestamps = false;

    protected $fillable = [
        'sales_detail_id',
        'goods_id',
        'unit_cost',
    ];

    protected function casts(): array
    {
        return [
            'unit_cost' => 'decimal:2',
        ];
    }

    public function saleDetail(): BelongsTo
    {
        return $this->belongsTo(SaleDetail::class, 'sales_detail_id', 'sales_detail_id');
    }

    public function good(): BelongsTo
    {
        return $this->belongsTo(Good::class, 'goods_id', 'goods_id');
    }
}
