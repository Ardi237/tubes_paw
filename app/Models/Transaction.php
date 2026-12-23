<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $primaryKey = 'transaction_id';

    protected $fillable = [
        'transaction_number',
        'transaction_type_id',
        'transaction_categories_id',
        'created_by_user_id',
        'source_type',
        'transaction_date',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Transaksi posted tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Transaksi posted tidak dapat dihapus.'));
    }

    public function transactionType(): BelongsTo
    {
        return $this->belongsTo(TransactionType::class, 'transaction_type_id', 'transaction_type_id');
    }

    public function transactionCategory(): BelongsTo
    {
        return $this->belongsTo(TransactionCategory::class, 'transaction_categories_id', 'transaction_categories_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class, 'transaction_id', 'transaction_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(SysUser::class, 'created_by_user_id', 'user_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(TransactionReversal::class, 'original_transaction_id', 'transaction_id');
    }

    public function reverses(): HasOne
    {
        return $this->hasOne(TransactionReversal::class, 'reversal_transaction_id', 'transaction_id');
    }

    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class, 'transaction_id', 'transaction_id');
    }

    public function purchase(): HasOne
    {
        return $this->hasOne(Purchase::class, 'transaction_id', 'transaction_id');
    }
}
