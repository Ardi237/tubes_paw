<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class TransactionDetail extends Model
{
    protected $table = 'transaction_details';

    protected $primaryKey = 'transaction_detail_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'transaction_id',
        'account_id',
        'balance_before',
        'money_in',
        'money_out',
        'balance_after',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'balance_before' => 'decimal:2',
            'money_in' => 'decimal:2',
            'money_out' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Detail transaksi tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Detail transaksi tidak dapat dihapus.'));
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id', 'transaction_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'account_id');
    }
}
