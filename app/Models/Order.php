<?php

namespace App\Models;

use App\Support\Search;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];

    /** Internal: never part of what is sent to a shopper. */
    protected $hidden = ['internal_note'];

    /** What an order brings in, or still has to: the part paid with a gift card was given away. */
    public const MONEY_SQL = '(total - gift_card_amount)';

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
        'gift_card_id',
        'gift_card_amount',
        'gift_card_returned_at',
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
        'gift_card_amount' => 'decimal:2',
        'gift_card_returned_at' => 'datetime',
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

    public function giftCard(): BelongsTo
    {
        return $this->belongsTo(GiftCard::class);
    }

    /** What the shopper pays themselves, after the gift card. */
    public function amountDue(): float
    {
        return round($this->total - $this->gift_card_amount, 2);
    }

    /**
     * A cancelled order gives its credit back to the gift card; one that is
     * taken up again uses it again, as far as it is still there.
     */
    public function settleGiftCard(): void
    {
        $cancelled = $this->status === 'cancelled';
        if ($this->gift_card_amount <= 0 || $cancelled === ($this->gift_card_returned_at !== null)) {
            return;
        }

        DB::transaction(function () use ($cancelled) {
            if (! $card = GiftCard::lockForUpdate()->find($this->gift_card_id)) {
                return;
            }
            $amount = $cancelled ? (float) $this->gift_card_amount : min((float) $this->gift_card_amount, (float) $card->remaining_balance);
            $card->update(['remaining_balance' => $card->remaining_balance + ($cancelled ? $amount : -$amount)]);
            $this->update(['gift_card_returned_at' => $cancelled ? now() : null, 'gift_card_amount' => $amount]);
            ActivityLog::log('order.gift_card', "Order #{$this->order_number}: " . $this->money($amount) . ($cancelled ? ' went back to' : ' taken again from') . " gift card {$card->ending()}", $this);
        });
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
