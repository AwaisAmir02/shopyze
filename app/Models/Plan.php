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

    /** What it costs with $discount percent off, for each currency it has a price in. @return array<string, float> */
    public function amounts(int $discount = 0): array
    {
        return collect(['USD' => $this->price, 'PKR' => $this->price_pkr])
            ->reject(fn ($amount) => $amount === null)
            ->map(fn ($amount) => round($amount * (100 - $discount) / 100, 2))
            ->all();
    }

    /** "$10", "Rs 2,800": the amounts as people read them, without empty decimals. @return array<string, string> */
    public function prices(int $discount = 0): array
    {
        return self::read($this->amounts($discount));
    }

    /** @param array<string, float> $amounts by currency @return array<string, string> */
    public static function read(array $amounts): array
    {
        return collect($amounts)->map(fn ($amount, $code) => preg_replace('/\.00$/', '', Currency::format($amount, $code)))->all();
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
