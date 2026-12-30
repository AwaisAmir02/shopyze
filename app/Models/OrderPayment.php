<?php

namespace App\Models;

use App\Services\Payments\PaymentStatus;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One try to pay an order online, at the store's own Safepay account. */
class OrderPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'order_id', 'reference', 'amount', 'currency', 'status', 'refunded_amount', 'problem'];

    protected $casts = ['amount' => 'decimal:2', 'refunded_amount' => 'decimal:2', 'status' => PaymentStatus::class];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Not known to be paid; after a failed attempt the shopper can still pay on the same page. */
    public function scopeOpen($query): void
    {
        $query->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Failed]);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [PaymentStatus::Pending, PaymentStatus::Failed], true);
    }

    /** What can still go back. */
    public function left(): float
    {
        return $this->status === PaymentStatus::Paid ? round($this->amount - $this->refunded_amount, 2) : 0.0;
    }
}
