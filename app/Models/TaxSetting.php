<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TaxSetting extends Model
{
    use BelongsToTenant;

    /** The name of the example that every new store starts with (TenantProvisioner). Saving the taxes writes them without a name. */
    public const STARTER = 'Sales Tax';

    protected $fillable = [
        'tenant_id',
        'name',
        'country_code',
        'rate_percentage',
        'is_active',
    ];

    protected $casts = [
        'rate_percentage' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
