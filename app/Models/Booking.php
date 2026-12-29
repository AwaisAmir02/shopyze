<?php

namespace App\Models;

use App\Support\StoreTime;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An appointment for a service. The order has the customer, the price and the status. */
class Booking extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'order_id', 'product_id', 'client_user_id', 'staff_name', 'starts_at', 'ends_at'];

    protected $casts = ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function length(): string
    {
        return StoreTime::length((int) $this->starts_at->diffInMinutes($this->ends_at));
    }

    /** Those that take up someone's time. */
    public function scopeActive($query): void
    {
        $query->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'));
    }

    public function scopeBetween($query, $from, $to): void
    {
        $query->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }

    /** Whether someone else has this time by now, for a cancelled booking that is taken up again. */
    public function isTaken(): bool
    {
        return $this->client_user_id !== null && $this->ends_at->isFuture()
            && self::active()->between($this->starts_at, $this->ends_at)->where('client_user_id', $this->client_user_id)->whereKeyNot($this->id)->exists();
    }
}
