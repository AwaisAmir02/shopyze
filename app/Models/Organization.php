<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The stores of one owner. Each keeps its own address, data, staff and
 * subscription, and has an Owner account of its own for that owner. The
 * primary store pays the full price of its plan, the others get a discount
 * (Subscription::$discount_percent).
 */
class Organization extends Model
{
    public const MAX_STORES = 10;

    protected $fillable = [
        'name',
        'owner_name',
        'owner_email',
        'primary_tenant_id',
    ];

    /** Oldest first. */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class)->orderBy('id');
    }

    public function primaryTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'primary_tenant_id');
    }
}
