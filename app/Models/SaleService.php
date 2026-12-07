<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleService extends Model
{
    protected $table = 'sales_services';

    protected $primaryKey = 'sales_detail_id';

    public $timestamps = false;

    protected $fillable = [
        'sales_detail_id',
        'service_variant_id',
    ];


    public function saleDetail(): BelongsTo
    {
        return $this->belongsTo(SaleDetail::class, 'sales_detail_id', 'sales_detail_id');
    }

    public function serviceVariant(): BelongsTo
    {
        return $this->belongsTo(ServiceVariant::class, 'service_variant_id', 'service_variant_id');
    }
}
