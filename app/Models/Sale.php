<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $table = 'sales';

    protected $primaryKey = 'sales_id';

    protected $fillable = [
        'transaction_id',
        'user_id',
        'sales_number',
        'sales_date',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'sales_date' => 'datetime',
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

    public function details(): HasMany
    {
        return $this->hasMany(SaleDetail::class, 'sales_id', 'sales_id');
    }
}
