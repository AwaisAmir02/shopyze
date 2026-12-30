<?php

namespace App\Models;

use App\Mail\Orders\CheckoutReminder;
use App\Support\Currency;
use App\Support\TenantUrl;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Mail;

class AbandonedCheckout extends Model
{
    use BelongsToTenant;

    /** Until then the shopper may still be filling in the form. */
    public const STALE_MINUTES = 60;
    /** Rows are deleted after that (checkouts:prune). */
    public const KEEP_DAYS = 90;
    public const MAX_REMINDERS = 3;
    public const HOURS_BETWEEN = 24;

    protected $fillable = ['tenant_id', 'token', 'email', 'cart', 'value', 'currency_code', 'last_active_at', 'reminders', 'reminded_at', 'order_id', 'recovered_at'];

    protected $hidden = ['token'];

    protected $casts = [
        'cart' => 'array',
        'value' => 'decimal:2',
        'last_active_at' => 'datetime',
        'reminded_at' => 'datetime',
        'recovered_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Left behind, or brought back by a reminder. */
    public function scopeAbandoned($query): void
    {
        $query->where('last_active_at', '<=', now()->subMinutes(self::STALE_MINUTES))->orWhereNotNull('recovered_at');
    }

    /** Why no reminder can be sent now; null when one can. */
    public function reminderProblem(): ?string
    {
        return match (true) {
            $this->recovered_at !== null => 'This shopper has ordered.',
            $this->last_active_at->gt(now()->subMinutes(self::STALE_MINUTES)) => 'This shopper was here a moment ago. Give them time to finish.',
            $this->reminders >= self::MAX_REMINDERS => 'You have reminded this shopper ' . self::MAX_REMINDERS . ' times, which is the most.',
            $this->reminded_at?->gt(now()->subHours(self::HOURS_BETWEEN)) === true => 'You reminded this shopper less than a day ago.',
            default => null,
        };
    }

    /** Sends a reminder. False when another one went out at the same moment. */
    public function remind(): bool
    {
        // Written down first: nobody gets the email twice.
        $isOurs = self::whereKey($this->id)->whereNull('recovered_at')->where('reminders', $this->reminders)->update(['reminders' => $this->reminders + 1, 'reminded_at' => now()]);
        if (! $isOurs) {
            return false;
        }
        $lines = array_map(fn ($line) => [
            'name' => $line['name'] . ($line['variant_name'] ? " ({$line['variant_name']})" : ''),
            'qty' => (int) $line['qty'],
            'price' => $this->money($line['price'] * $line['qty']),
        ], array_values($this->cart));
        $store = app('tenant');
        Mail::to($this->email)->send(new CheckoutReminder($store, $lines, TenantUrl::forTenant($store, route('storefront.checkout.resume', $this->token, false))));

        return true;
    }

    public function money(float|string $amount): string
    {
        return Currency::format($amount, $this->currency_code);
    }
}
