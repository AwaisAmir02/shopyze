<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** An email that goes out by itself, once to each order or customer it is about (RunAutomations). */
class Automation extends Model
{
    use BelongsToTenant;

    public const ORDER = 'order_status';

    public const CUSTOMER = 'customer_created';

    public const TRIGGERS = [self::ORDER => 'An order has had a status for some days', self::CUSTOMER => 'Someone became a customer some days ago'];

    public const MAX_PER_STORE = 20;

    public const MAX_DAYS = 365;

    /** If the daily run was missed, it still sends what was due in these days, and nothing older. */
    private const CATCH_UP_DAYS = 7;

    protected $fillable = ['tenant_id', 'trigger', 'order_status', 'days', 'subject', 'body', 'on_since'];

    protected $casts = ['on_since' => 'datetime'];

    protected static function booted(): void
    {
        // With another rule it starts anew: its days are counted from now on.
        static::updating(function (self $automation) {
            if ($automation->on_since && $automation->isDirty(['trigger', 'order_status', 'days'])) {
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
        return $this->trigger === self::ORDER;
    }

    public function when(): string
    {
        $days = $this->days . ' ' . str('day')->plural($this->days);

        return $this->isAboutOrders() ? "{$days} after an order became {$this->order_status}, if it still is" : "{$days} after someone became a customer";
    }

    /** The orders or customers whose day has come and who haven't had this email. */
    public function due(): Builder
    {
        $from = $this->on_since->max(now()->subDays(self::CATCH_UP_DAYS));
        $query = $this->isAboutOrders()
            ? Order::with('customer')->where('status', $this->order_status)->whereHas('customer', fn ($q) => $q->whereNull('unsubscribed_at'))
            : Customer::whereNull('unsubscribed_at');
        $table = $query->getModel()->getTable();

        return $query->whereBetween($this->isAboutOrders() ? 'status_since' : 'created_at', [$from->copy()->subDays($this->days), now()->subDays($this->days)])
            ->whereNotExists(fn ($q) => $q->from('automation_sent_to')->where('automation_id', $this->id)->where('record_type', $table)->whereColumn('record_id', "{$table}.id"));
    }

    /** Writes down that the record has had it. False if it had already. */
    public function markSent(Order|Customer $record): bool
    {
        return DB::table('automation_sent_to')->insertOrIgnore(['automation_id' => $this->id, 'record_type' => $record->getTable(), 'record_id' => $record->id, 'sent_at' => now()]) === 1;
    }

    /** @return \Illuminate\Support\Collection<int, int> emails sent, by automation */
    public static function sentCounts(): \Illuminate\Support\Collection
    {
        return DB::table('automation_sent_to')->whereIn('automation_id', self::query()->select('id'))->groupBy('automation_id')->selectRaw('automation_id, COUNT(*) AS n')->pluck('n', 'automation_id');
    }
}
