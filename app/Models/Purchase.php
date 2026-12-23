<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $table = 'purchases';

    protected $primaryKey = 'purchase_id';

    protected $fillable = [
        'supplier_id',
        'user_id',
        'payment_account_id',
        'transaction_id',
        'purchase_number',
        'purchase_date',
        'status',
        'total_amount',
        'notes',
        'submitted_at',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'datetime',
            'total_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(
            Supplier::class,
            'supplier_id',
            'supplier_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            SysUser::class,
            'user_id',
            'user_id'
        );
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(
            Transaction::class,
            'transaction_id',
            'transaction_id'
        );
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(
            Account::class,
            'payment_account_id',
            'account_id'
        );
    }

    public function details(): HasMany
    {
        return $this->hasMany(
            PurchaseDetail::class,
            'purchase_id',
            'purchase_id'
        );
    }
}
