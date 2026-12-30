<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'status',
        'is_trial',
        'discount_percent',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'is_trial' => 'boolean',
        'discount_percent' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** What the store pays for each month or year, after its discount. @return array<string, float> by currency */
    public function amounts(): array
    {
        return $this->plan->amounts($this->discount_percent);
    }

    /** The same as people read it. @return array<string, string> */
    public function prices(): array
    {
        return $this->plan->prices($this->discount_percent);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }
}
