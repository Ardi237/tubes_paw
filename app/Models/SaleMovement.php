<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleMovement extends Model
{
    protected $table = 'sale_movements';

    protected $primaryKey = 'product_movement_id';

    public $timestamps = false;

    protected $fillable = [
        'product_movement_id',
        'sales_detail_id',
    ];


    public function productMovement(): BelongsTo
    {
        return $this->belongsTo(ProductMovement::class, 'product_movement_id', 'product_movement_id');
    }

    public function saleDetail(): BelongsTo
    {
        return $this->belongsTo(SaleDetail::class, 'sales_detail_id', 'sales_detail_id');
    }
}
