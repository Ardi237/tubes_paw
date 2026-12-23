<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionReversal extends Model
{
    protected $table = 'transaction_reversals';

    protected $primaryKey = 'transaction_reversal_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'original_transaction_id',
        'reversal_transaction_id',
        'performed_by_user_id',
        'reason',
    ];

    public function originalTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'original_transaction_id', 'transaction_id');
    }

    public function reversalTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'reversal_transaction_id', 'transaction_id');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(SysUser::class, 'performed_by_user_id', 'user_id');
    }
}
