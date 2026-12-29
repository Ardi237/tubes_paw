<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalePayment extends Model
{
    protected $primaryKey = 'sale_payment_id';

    protected $fillable = [
        'sales_id',
        'method',
        'paid_amount',
        'cash_received',
        'change_amount',
        'reference',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'paid_amount' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sales_id', 'sales_id');
    }
}
