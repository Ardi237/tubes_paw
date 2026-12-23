<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_POSTED = 'posted';

    public const STATUS_SUBMITTED = 'submitted';

    protected $table = 'sales';

    protected $primaryKey = 'sales_id';

    protected $fillable = [
        'transaction_id',
        'payment_account_id',
        'user_id',
        'sales_number',
        'sales_date',
        'status',
        'total_amount',
        'description',
        'submitted_at',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'sales_date' => 'datetime',
            'total_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id', 'transaction_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(SysUser::class, 'user_id', 'user_id');
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'payment_account_id', 'account_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(SaleDetail::class, 'sales_id', 'sales_id');
    }
}
