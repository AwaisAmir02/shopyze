<?php

namespace App\Models;

use App\Exceptions\OrderStatusRefused;
use App\Services\Orders\OrderWriter;
use App\Services\Payments\PaymentStatus;
use App\Support\Currency;
use App\Support\Search;
use App\Support\StoreTime;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];

    /** Internal: never part of what is sent to a shopper. */
    protected $hidden = ['internal_note'];

    /** Where an order came from => how the admin calls it. */
    public const SOURCES = ['online' => 'Online store', 'draft' => 'Created by you', self::IN_PERSON => 'In person', self::BOOKING => 'Appointment'];

    /** Sold over the counter. */
    public const IN_PERSON = 'in_person';

    /** An appointment for a service (Booking). */
    public const BOOKING = 'booking';

    /** The payment method of an order that is, or is to be, paid at checkout. */
    public const ONLINE = 'online';

    /** The payment method of an order of a company that pays an invoice (Company::$payment_terms). */
    public const TERMS = 'terms';

    public const PAYMENT_METHODS = ['cash' => 'In cash', 'card' => 'By card'];

    /** The shipping method of an order that isn't sent. */
    public const PICKUP = 'Pickup';

    /** What an order brings in, or still has to: the part paid with a gift card was given away, refunds went back. */
    public const MONEY_SQL = '(total - gift_card_amount - refunded_amount)';

    /** The same in the store's currency, for orders of scopeInStoreCurrency(). */
    public const STORE_MONEY_SQL = '(' . self::MONEY_SQL . ' / COALESCE(exchange_rate, 1))';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'company_id',
        'company_name',
        'po_number',
        'order_number',
        'source',
        'location_id',
        'sale_key',
        'currency_code',
        'base_currency',
        'exchange_rate',
        'status',
        'status_since',
        'subtotal',
        'coupon_discount',
        'coupon_code',
        'coupon_id',
        'coupon_returned_at',
        'shipping_method',
        'shipping_cost',
        'tax_cost',
        'total',
        'gift_card_id',
        'gift_card_amount',
        'gift_card_returned_at',
        'stock_returned_at',
        'refunded_amount',
        'gift_card_refunded',
        'payment_status',
        'payment_method',
        'due_on',
        'shipping_address',
        'tracking_number',
        'internal_note',
    ];

    protected $casts = [
        'due_on' => 'date',
        'status_since' => 'datetime',
        'review_asked_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'coupon_discount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'tax_cost' => 'decimal:2',
        'total' => 'decimal:2',
        'gift_card_amount' => 'decimal:2',
        'gift_card_returned_at' => 'datetime',
        'stock_returned_at' => 'datetime',
        'coupon_returned_at' => 'datetime',
        'refunded_amount' => 'decimal:2',
        'gift_card_refunded' => 'decimal:2',
        'shipping_address' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $order) {
            if ($order->isDirty('status')) {
                $order->status_since = now();
            }
        });
    }

    /**
     * Those that can be counted in the store's present currency: made in it,
     * or in the currency of a market while it was the store's. Orders from
     * before currencies were recorded have none, and are in the store's.
     */
    public function scopeInStoreCurrency(Builder $query): void
    {
        $query->whereRaw(self::STORE_CURRENCY_SQL, [Currency::current()]);
    }

    public const STORE_CURRENCY_SQL = '(COALESCE(base_currency, currency_code) = ? OR currency_code IS NULL)';

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** Orders whose invoice is still to be paid. */
    public function scopeUnpaidInvoice(Builder $query): void
    {
        $query->where('payment_method', self::TERMS)->where('payment_status', '!=', 'paid')->where('status', '!=', 'cancelled');
    }

    public function isOverdue(): bool
    {
        return $this->payment_method === self::TERMS && $this->payment_status !== 'paid' && $this->status !== 'cancelled' && $this->due_on?->lt(StoreTime::today());
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** What of it customers can review: the products that are still in the store. @return \Illuminate\Database\Eloquent\Collection<int, Product> */
    public function toReview(): \Illuminate\Database\Eloquent\Collection
    {
        return Product::with('images')->where('status', 'active')->whereIn('id', $this->items()->select('product_id'))->orderBy('id')->get();
    }

    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class);
    }

    /** Whether goods go to the customer, or wait for them: not after a sale at the counter or an appointment. */
    public function needsDelivery(): bool
    {
        return ! in_array($this->source, [self::IN_PERSON, self::BOOKING], true);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class)->latest('id');
    }

    /** Tries to pay it online. */
    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function awaitsOnlinePayment(): bool
    {
        return $this->payment_method === self::ONLINE && $this->payment_status !== 'paid' && $this->status !== 'cancelled';
    }

    /**
     * The payment as somebody at the store says it is. What was paid online
     * stays paid, also when their page was opened before the money came in.
     */
    public function setPayment(string $status): bool
    {
        $before = $this->payment_status;
        if ($status === $before) {
            return true;
        }
        $isPaidOnline = $this->payment_method === self::ONLINE && $this->payments()->where('status', PaymentStatus::Paid)->exists();
        if ($isPaidOnline) {
            return false;
        }
        // Paid in another way after all.
        $method = $this->payment_method === self::ONLINE && $status === 'paid' ? null : $this->payment_method;
        $this->update(['payment_status' => $status, 'payment_method' => $method]);
        ActivityLog::log('order.payment_changed', "Order #{$this->order_number} payment: {$before} → {$status}", $this);

        return true;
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

    /** The cash that was taken and not given back. */
    public function refundableCash(): float
    {
        return $this->payment_status === 'paid' ? max(0, round($this->amountDue() - $this->refunded_amount, 2)) : 0.0;
    }

    /** What a refund can be at most, with what can go back on the gift card. */
    public function refundable(): float
    {
        return round($this->refundableCash() + ($this->gift_card_returned_at ? 0 : $this->gift_card_amount - $this->gift_card_refunded), 2);
    }

    /** @return array<int, int> order item id => how many of it are not in a return yet */
    public function returnable(): array
    {
        $left = $this->items->pluck('qty', 'id')->all();
        foreach ($this->returns->where('status', '!=', OrderReturn::REJECTED) as $return) {
            foreach ($return->items as $line) {
                $left[$line['order_item_id']] = max(0, ($left[$line['order_item_id']] ?? 0) - $line['qty']);
            }
        }

        return $left;
    }

    /** Customers can ask once they have the goods; the store can open a return at any time. */
    public function customerMayReturn(): bool
    {
        return $this->source !== self::BOOKING && in_array($this->status, ['shipped', 'completed'], true) && array_sum($this->returnable()) > 0;
    }

    /**
     * A cancelled order puts its goods back where they came from; one that is taken up
     * again takes them out again. What was sent back in a return was settled
     * there. Call it inside a transaction that holds the order.
     *
     * @throws OrderStatusRefused when the goods are no longer there
     */
    public function settleStock(): void
    {
        $cancelled = $this->status === 'cancelled';
        if ($cancelled === ($this->stock_returned_at !== null)) {
            return;
        }

        $sentBack = [];
        foreach ($this->returns()->where('status', OrderReturn::REFUNDED)->get() as $return) {
            foreach ($return->items as $line) {
                $sentBack[$line['order_item_id']] = ($sentBack[$line['order_item_id']] ?? 0) + $line['qty'];
            }
        }
        $lines = $this->items()->with('product.variants', 'variant')->get()
            // The variant was removed since: there is nothing left to count.
            ->reject(fn ($item) => $item->variant_id === null && $item->product?->variants->isNotEmpty())
            ->map(fn ($item) => ['product_id' => $item->product_id, 'variant_id' => $item->variant_id, 'name' => $item->label(), 'qty' => $item->qty - ($sentBack[$item->id] ?? 0)])
            ->filter(fn ($line) => $line['qty'] > 0)->values()->all();

        if (! $cancelled && $short = OrderWriter::lockStock($lines, $this->location_id)) {
            throw new OrderStatusRefused('It stays cancelled, because there is not enough in stock: '
                . implode(', ', array_map(fn ($line) => "{$line['label']} (needs {$line['wanted']}, has {$line['available']})", $short)) . '.');
        }
        foreach (OrderWriter::inOrder($lines) as $line) {
            OrderWriter::moveStock($line, $cancelled ? $line['qty'] : -$line['qty'], $this->location_id);
        }
        $this->update(['stock_returned_at' => $cancelled ? now() : null]);
        if ($lines) {
            ActivityLog::log('order.stock', "Order #{$this->order_number}: items " . ($cancelled ? 'back in stock' : 'taken from stock again'), $this);
        }
    }

    /**
     * A cancelled order didn't use its coupon; one that is taken up again
     * uses it again, also when others had its last use in the meantime: the
     * customer keeps the price they ordered at. Call it inside a transaction
     * that holds the order.
     */
    public function settleCoupon(): void
    {
        $cancelled = $this->status === 'cancelled';
        if (! $this->coupon_id || $cancelled === ($this->coupon_returned_at !== null)) {
            return;
        }
        Coupon::whereKey($this->coupon_id)->update(['used_count' => DB::raw($cancelled ? 'GREATEST(used_count - 1, 0)' : 'used_count + 1')]);
        $this->update(['coupon_returned_at' => $cancelled ? now() : null]);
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
            // Returns may have put a part of it back before.
            $used = $this->gift_card_amount - $this->gift_card_refunded;
            $amount = round($cancelled ? $used : min($used, (float) $card->remaining_balance), 2);
            $card->update(['remaining_balance' => $card->remaining_balance + ($cancelled ? $amount : -$amount)]);
            $this->update(['gift_card_returned_at' => $cancelled ? now() : null, 'gift_card_amount' => $amount + $this->gift_card_refunded]);
            ActivityLog::log('order.gift_card', "Order #{$this->order_number}: " . $this->money($amount) . ($cancelled ? ' went back to' : ' taken again from') . " gift card {$card->ending()}", $this);
        });
    }

    /** By its number, tracking number, the company's purchase order number, delivery address (with the phone number), or the customer. */
    public function scopeSearch($query, string $text): void
    {
        $like = Search::contains($text);
        $query->where(fn ($q) => Search::orPhone($q->whereAny(['order_number', 'shipping_address', 'tracking_number', 'po_number'], 'like', $like)
            ->orWhereHas('customer', fn ($q) => $q->whereAny(['name', 'email'], 'like', $like)), 'shipping_address', $text));
    }

    /** The phone number the shopper gave, which checkout writes into the delivery address. */
    public function phone(): ?string
    {
        return is_string($this->shipping_address) && preg_match('/^Phone:\s*(\S.*)$/m', $this->shipping_address, $match) ? trim($match[1]) : null;
    }

    /** @return array{address: string, country_code: string}|array{} the street address and country of OrderWriter::address() */
    public function addressParts(): array
    {
        return is_string($this->shipping_address) && preg_match('/^[^\n]*\n(.+)\n([A-Z]{2})(\nPhone:.*)?$/s', $this->shipping_address, $match)
            ? ['address' => $match[1], 'country_code' => $match[2]] : [];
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
