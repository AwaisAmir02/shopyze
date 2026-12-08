<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'order_number',
        'currency_code',
        'status',
        'subtotal',
        'coupon_discount',
        'shipping_method',
        'shipping_cost',
        'tax_cost',
        'total',
        'payment_status',
        'shipping_address',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'coupon_discount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'tax_cost' => 'decimal:2',
        'total' => 'decimal:2',
        'shipping_address' => 'array',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * An amount in the currency this order was placed in (falls back to the
     * store's current currency for an order without one).
     */
    public function money(float|int|string|null $amount): string
    {
        return \App\Support\Currency::format($amount, $this->currency_code ?: \App\Support\Currency::current($this->relationLoaded('tenant') ? $this->tenant : null));
    }
}
