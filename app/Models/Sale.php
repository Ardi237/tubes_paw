<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_POSTED = 'posted';

    public const STATUS_SUBMITTED = 'submitted';

    public const ORDER_MODE_DIRECT = 'direct';

    public const ORDER_MODE_TITIP = 'titip';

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
        'order_mode',
        'whatsapp_number',
        'job_note',
        'pickup_due_at',
        'accepted_at',
        'cancelled_at',
        'cancelled_by_user_id',
        'cancellation_reason',
        'submitted_at',
        'posted_at',
        'store_profile_id',
        'invoice_number',
        'invoice_issued_at',
        'receipt_number',
        'receipt_issued_at',
        'store_name_snapshot',
        'store_address_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'sales_date' => 'datetime',
            'total_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'posted_at' => 'datetime',
            'pickup_due_at' => 'datetime',
            'accepted_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'invoice_issued_at' => 'datetime',
            'receipt_issued_at' => 'datetime',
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

    public function payment(): HasOne
    {
        return $this->hasOne(SalePayment::class, 'sales_id', 'sales_id');
    }

    public function storeProfile(): BelongsTo
    {
        return $this->belongsTo(StoreProfile::class, 'store_profile_id', 'store_profile_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(SysUser::class, 'cancelled_by_user_id', 'user_id');
    }
}
