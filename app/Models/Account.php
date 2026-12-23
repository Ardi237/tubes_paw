<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Account extends Model
{
    protected $table = 'account';

    protected $primaryKey = 'account_id';

    protected $fillable = [
        'account_type_id',
        'account_name',
        'account_number',
        'user_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function accountType(): BelongsTo
    {
        return $this->belongsTo(AccountType::class, 'account_type_id', 'account_type_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(SysUser::class, 'user_id', 'user_id');
    }

    public function balance(): HasOne
    {
        return $this->hasOne(AccountBalance::class, 'account_id', 'account_id');
    }

    public function transactionDetails(): HasMany
    {
        return $this->hasMany(TransactionDetail::class, 'account_id', 'account_id');
    }

    public function salesPayments(): HasMany
    {
        return $this->hasMany(Sale::class, 'payment_account_id', 'account_id');
    }
}
