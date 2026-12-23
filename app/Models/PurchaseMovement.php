<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseMovement extends Model
{
    protected $table = 'purchase_movements';

    protected $primaryKey = 'product_movement_id';

    public $timestamps = false;

    protected $fillable = [
        'product_movement_id',
        'purchase_detail_id',
    ];

    public function purchaseDetail(): BelongsTo
    {
        return $this->belongsTo(
            PurchaseDetail::class,
            'purchase_detail_id',
            'purchase_detail_id'
        );
    }

    public function productMovement(): BelongsTo
    {
        return $this->belongsTo(
            ProductMovement::class,
            'product_movement_id',
            'product_movement_id'
        );
    }
}
