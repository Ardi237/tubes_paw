<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceVariant extends Model
{
    protected $table = 'service_variants';

    protected $primaryKey = 'service_variant_id';

    protected $fillable = [
        'services_id',
        'variant_name',
        'selling_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'services_id', 'services_id');
    }

    public function saleServices(): HasMany
    {
        return $this->hasMany(SaleService::class, 'service_variant_id', 'service_variant_id');
    }
}
