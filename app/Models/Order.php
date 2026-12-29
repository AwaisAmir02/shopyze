<?php

namespace App\Models;

use App\Support\Search;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];

    /** Internal: never part of what is sent to a shopper. */
    protected $hidden = ['internal_note'];

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'order_number',
        'currency_code',
        'status',
        'subtotal',
        'coupon_discount',
        'coupon_code',
        'shipping_method',
        'shipping_cost',
        'tax_cost',
        'total',
        'payment_status',
        'shipping_address',
        'tracking_number',
        'internal_note',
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

    /** By its number, tracking number, delivery address (with the phone number), or the customer. */
    public function scopeSearch($query, string $text): void
    {
        $like = Search::contains($text);
        $query->where(fn ($q) => Search::orPhone($q->whereAny(['order_number', 'shipping_address', 'tracking_number'], 'like', $like)
            ->orWhereHas('customer', fn ($q) => $q->whereAny(['name', 'email'], 'like', $like)), 'shipping_address', $text));
    }

    /** The phone number the shopper gave, which checkout writes into the delivery address. */
    public function phone(): ?string
    {
        return is_string($this->shipping_address) && preg_match('/^Phone:\s*(\S.*)$/m', $this->shipping_address, $match) ? trim($match[1]) : null;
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
