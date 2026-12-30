<?php

namespace App\Models;

use App\Services\Checkout\Bag;
use App\Support\StoreTime;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A customer who buys a product again and again (Product::$repeat_months).
 * Nothing is charged by itself: when the next order is due they get an email
 * with a link that puts the product in their bag. Every new order of it moves
 * the date. Not to be confused with Subscription, a store's plan at the platform.
 */
class ProductSubscription extends Model
{
    use BelongsToTenant;

    /** So many emails without an order, and it ends. */
    public const MAX_REMINDERS = 3;

    protected $fillable = ['tenant_id', 'customer_id', 'product_id', 'variant_id', 'last_order_id', 'qty', 'repeat_months', 'next_on', 'reminders', 'reminded_on', 'token', 'paused_at', 'cancelled_at'];

    protected $casts = ['next_on' => 'date', 'reminded_on' => 'date', 'paused_at' => 'datetime', 'cancelled_at' => 'datetime', 'qty' => 'integer', 'repeat_months' => 'integer', 'reminders' => 'integer'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function lastOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'last_order_id');
    }

    /** An order that was cancelled started nothing. */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('cancelled_at')->whereDoesntHave('lastOrder', fn ($q) => $q->where('status', 'cancelled'));
    }

    public function isActive(): bool
    {
        return $this->cancelled_at === null && $this->lastOrder?->status !== 'cancelled';
    }

    /**
     * After an order was cancelled, or taken up again. A subscription goes
     * back to the order before it, so that it doesn't end because a later one
     * fell through; without one it waits for this order (isActive()).
     */
    public static function settle(Order $order): void
    {
        if ($order->status !== 'cancelled') {
            // Not over a later order, nor after the customer stopped it.
            $behind = self::where('customer_id', $order->customer_id)->whereNull('cancelled_at')->where('last_order_id', '<', $order->id)->get();
            foreach ($order->items as $item) {
                $behind->first(fn ($one) => $one->product_id === $item->product_id && $one->variant_id === $item->variant_id)?->countFrom($order, $item->qty);
            }

            return;
        }
        foreach (self::where('last_order_id', $order->id)->get() as $subscription) {
            $before = OrderItem::where('product_id', $subscription->product_id)->where('variant_id', $subscription->variant_id)
                ->whereHas('order', fn ($q) => $q->where('customer_id', $subscription->customer_id)->where('status', '!=', 'cancelled')->where('id', '<', $order->id))
                ->latest('order_id')->first();
            if ($before) {
                $subscription->countFrom($before->order, $before->qty);
            }
        }
    }

    private function countFrom(Order $order, int $qty): void
    {
        $this->update([
            'last_order_id' => $order->id, 'qty' => $qty,
            'next_on' => $order->created_at->copy()->setTimezone(StoreTime::zone())->startOfDay()->addMonthsNoOverflow($this->repeat_months),
        ]);
    }

    /** Starts, or moves on, a subscription for everything in the order that is sold as one. */
    public static function follow(Order $order): void
    {
        foreach ($order->items()->with('product')->get() as $item) {
            if (! $order->customer_id || ! $item->product?->repeat_months) {
                continue;
            }
            $which = ['customer_id' => $order->customer_id, 'product_id' => $item->product_id, 'variant_id' => $item->variant_id];
            $subscription = self::firstOrNew($which, ['token' => Str::random(48)]);
            // What the customer chose stays, as long as they may choose. So does a pause.
            $months = $subscription->exists && $item->product->repeat_is_flexible ? $subscription->repeat_months : $item->product->repeat_months;
            $subscription->fill([
                'last_order_id' => $order->id, 'qty' => $item->qty, 'repeat_months' => $months,
                'next_on' => StoreTime::today()->addMonthsNoOverflow($months),
                'reminders' => 0, 'reminded_on' => null, 'cancelled_at' => null,
            ])->save();
        }
    }

    public function cancel(): void
    {
        $this->cancelled_at ?? $this->update(['cancelled_at' => now(), 'paused_at' => null]);
    }

    /** Leaves out one order. It doesn't count as a reminder without an order. */
    public function skip(): void
    {
        $this->update(['next_on' => $this->next_on->copy()->addMonthsNoOverflow($this->repeat_months)]);
    }

    /** No reminders until resume(). */
    public function pause(): void
    {
        $this->paused_at ?? $this->update(['paused_at' => now()]);
    }

    /** What fell due in the meantime is due tomorrow. */
    public function resume(): void
    {
        $this->paused_at && $this->update(['paused_at' => null, 'next_on' => $this->next_on->max(StoreTime::today()->addDay())]);
    }

    /** Another rhythm, counted from the last order. */
    public function repeatEvery(int $months): void
    {
        if ($months === $this->repeat_months) {
            return;
        }
        $from = ($this->lastOrder?->created_at ?? now())->copy()->setTimezone(StoreTime::zone())->startOfDay();
        $this->update(['repeat_months' => $months, 'next_on' => $from->addMonthsNoOverflow($months)->max(StoreTime::today()->addDay())]);
    }

    /** What the link in the reminder puts into the bag: empty when it can't be bought now. */
    public function bag(): array
    {
        return Bag::refreshed([['product_id' => $this->product_id, 'variant_id' => $this->variant_id, 'qty' => $this->qty]]);
    }

    public function label(): string
    {
        return "{$this->product->name}" . ($this->variant ? " ({$this->variant->name}: {$this->variant->value})" : '');
    }

    public function rhythm(): string
    {
        return Product::REPEATS[$this->repeat_months] ?? "Every {$this->repeat_months} months";
    }
}
