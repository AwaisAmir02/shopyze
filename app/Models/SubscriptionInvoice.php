<?php

namespace App\Models;

use App\Support\Currency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A payment for a store's plan. The super admin records it on the subscription's screen. */
class SubscriptionInvoice extends Model
{
    /** The gateway of a payment the super admin took themselves and wrote down here. */
    public const GATEWAY_MANUAL = 'manual';

    protected $fillable = [
        'subscription_id',
        'amount',
        'currency',
        'gateway',
        'transaction_id',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function formattedAmount(): string
    {
        return Currency::format($this->amount, $this->currency);
    }

    /** Only what was written down by hand can be a slip of the hand. */
    public function isCancellable(): bool
    {
        return $this->gateway === self::GATEWAY_MANUAL && $this->status === 'paid';
    }
}
