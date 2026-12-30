<?php

namespace App\Models;

use App\Plugins\StoreEvent;
use App\Support\Currency;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** What a store wants done by itself, an email or a tag, once for each order or customer it is about (Services\Marketing\Automations). */
class Automation extends Model
{
    use BelongsToTenant;

    public const ORDER = 'order_status';

    public const PLACED = 'order_placed';

    public const CUSTOMER = 'customer_created';

    public const TRIGGERS = [self::PLACED => 'An order is placed', self::ORDER => 'An order gets a status', self::CUSTOMER => 'Someone becomes a customer'];

    /** What happens in the store => the triggers it can be. An order comes with a status, so placing it counts as getting that one. */
    public const STARTED_BY = [
        StoreEvent::ORDER_PLACED => [self::PLACED, self::ORDER],
        StoreEvent::ORDER_STATUS_CHANGED => [self::ORDER],
        StoreEvent::CUSTOMER_CREATED => [self::CUSTOMER],
    ];

    public const MAX_PER_STORE = 20;

    public const MAX_DAYS = 365;

    /** If the daily run was missed, it still sends what was due in these days, and nothing older. */
    private const CATCH_UP_DAYS = 7;

    protected $fillable = ['tenant_id', 'trigger', 'order_status', 'days', 'min_total', 'customer_tag', 'sends_email', 'add_tag', 'subject', 'body', 'on_since'];

    protected $casts = ['on_since' => 'datetime', 'sends_email' => 'boolean', 'min_total' => 'decimal:2'];

    protected $attributes = ['sends_email' => true];

    protected static function booted(): void
    {
        // With another rule it starts anew: its days are counted from now on.
        static::updating(function (self $automation) {
            if ($automation->on_since && $automation->isDirty(['trigger', 'order_status', 'days', 'min_total', 'customer_tag', 'sends_email', 'add_tag'])) {
                $automation->on_since = now();
            }
        });
    }

    public function isOn(): bool
    {
        return $this->on_since !== null;
    }

    public function isAboutOrders(): bool
    {
        return $this->trigger !== self::CUSTOMER;
    }

    /** Whether the order is still what the automation is about; an email may have waited in the queue. */
    public function fits(Order $order): bool
    {
        return $this->trigger === self::PLACED ? $order->status !== 'cancelled' : $order->status === $this->order_status;
    }

    /** What the list calls it. */
    public function name(): string
    {
        return $this->subject ?? "Tag customers “{$this->add_tag}”";
    }

    public function when(): string
    {
        $days = $this->days . ' ' . str('day')->plural($this->days);

        return implode(', ', array_filter([
            match (true) {
                $this->trigger === self::CUSTOMER => $this->days ? "{$days} after someone became a customer" : 'As soon as someone becomes a customer',
                $this->trigger === self::PLACED => $this->days ? "{$days} after an order was placed, unless it was cancelled" : 'As soon as an order is placed',
                default => $this->days ? "{$days} after an order became {$this->order_status}, if it still is" : "As soon as an order is {$this->order_status}",
            },
            $this->min_total !== null ? 'orders of ' . Currency::format($this->min_total) . ' or more' : null,
            $this->customer_tag !== null ? "customers tagged “{$this->customer_tag}”" : null,
        ]));
    }

    /** The orders or customers that it is for and that it hasn't been done for, whatever the day. */
    public function waiting(): Builder
    {
        // A tag says nothing to the customer, so who unsubscribed gets it as well.
        $people = fn ($query) => $query->when(! $this->add_tag, fn ($q) => $q->whereNull('unsubscribed_at'))->when($this->customer_tag !== null, fn ($q) => $q->withTag($this->customer_tag));
        $query = match ($this->trigger) {
            self::CUSTOMER => $people(Customer::query()),
            self::PLACED => Order::where('status', '!=', 'cancelled')->where(fn ($q) => $q->whereNull('payment_method')->orWhere('payment_method', '!=', Order::ONLINE)->orWhere('payment_status', 'paid')),
            default => Order::where('status', $this->order_status),
        };
        if ($this->isAboutOrders()) {
            $query->with('customer')->whereHas('customer', $people)
                ->when($this->min_total !== null, fn ($q) => $q->inStoreCurrency()->whereRaw('total / COALESCE(exchange_rate, 1) >= ?', [$this->min_total]));
        }
        $table = $query->getModel()->getTable();

        return $query->whereNotExists(fn ($q) => $q->from('automation_sent_to')->where('automation_id', $this->id)->where('record_type', $table)->whereColumn('record_id', "{$table}.id"));
    }

    /** Those whose day has come. The ones without days were done when it happened. */
    public function due(): Builder
    {
        $from = $this->on_since->max(now()->subDays(self::CATCH_UP_DAYS));

        return $this->waiting()->whereBetween($this->trigger === self::ORDER ? 'status_since' : 'created_at', [$from->copy()->subDays($this->days), now()->subDays($this->days)]);
    }

    /** Writes down that it was done for the record. False if it had been already. */
    public function markSent(Order|Customer $record): bool
    {
        return DB::table('automation_sent_to')->insertOrIgnore(['automation_id' => $this->id, 'record_type' => $record->getTable(), 'record_id' => $record->id, 'sent_at' => now()]) === 1;
    }

    /** @return \Illuminate\Support\Collection<int, int> how often each was done, by automation */
    public static function sentCounts(): \Illuminate\Support\Collection
    {
        return DB::table('automation_sent_to')->whereIn('automation_id', self::query()->select('id'))->groupBy('automation_id')->selectRaw('automation_id, COUNT(*) AS n')->pluck('n', 'automation_id');
    }
}
