<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransactionType extends Model
{
    protected $table = 'transaction_type';

    protected $primaryKey = 'transaction_type_id';

    protected $fillable = [
        'transaction_type_code',
        'transaction_type_name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function categories(): HasMany
    {
        return $this->hasMany(TransactionCategory::class, 'transaction_type_id', 'transaction_type_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'transaction_type_id', 'transaction_type_id');
    }
}
