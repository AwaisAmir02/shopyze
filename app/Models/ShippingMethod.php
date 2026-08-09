<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ShippingMethod extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'name',
        'cost',
        'estimated_days',
    ];

    protected $casts = [
        'cost' => 'decimal:2',
    ];
}
