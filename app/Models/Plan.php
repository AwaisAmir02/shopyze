<?php

namespace App\Models;

use App\Support\Currency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'name',
        'price',
        'price_pkr',
        'billing_cycle',
        'max_products',
        'custom_domain_allowed',
        'allows_extra_stores',
        'features',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'price_pkr' => 'decimal:2',
        'custom_domain_allowed' => 'boolean',
        'allows_extra_stores' => 'boolean',
        'features' => 'array',
    ];

    /** "$10", "Rs 2,800": one per currency the plan has a price in, without empty decimals. */
    public function prices(): array
    {
        return collect(['USD' => $this->price, 'PKR' => $this->price_pkr])
            ->reject(fn ($amount) => $amount === null)
            ->map(fn ($amount, $code) => preg_replace('/\.00$/', '', Currency::format($amount, $code)))
            ->all();
    }

    /** "month" or "year": what the price is per. */
    public function period(): string
    {
        return $this->billing_cycle === 'yearly' ? 'year' : 'month';
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
