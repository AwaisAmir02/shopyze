<?php

namespace App\Models;

use App\Services\Payments\PaymentStatus;
use App\Services\Sales\ProductType;
use App\Support\Currency;
use App\Traits\BelongsToTenant;
use App\Traits\HasProductType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Something a store bought from GetShopyze. The store owns it while the
 * purchase is paid. Every ProductType has its own subclass.
 */
class Purchase extends Model
{
    use BelongsToTenant, HasProductType;

    public const TYPE = null;

    /** The gateway of a free purchase: used before it went on sale, or given by the super admin. */
    public const GATEWAY_EXISTING = 'existing';

    protected $table = 'purchases';

    protected $fillable = [
        'tenant_id', 'tenant_slug', 'product_key', 'price_paid', 'currency',
        'status', 'gateway', 'gateway_reference', 'problem',
    ];

    protected $casts = [
        'product_type' => ProductType::class,
        'price_paid' => 'decimal:2',
        'status' => PaymentStatus::class,
    ];

    /** Not known to be paid. A failed one counts: at some gateways the owner can try again on the same payment. */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Failed]);
    }

    /** Paid for with money, and not refunded. */
    public function scopeSold(Builder $query): void
    {
        $query->where('status', PaymentStatus::Paid)->where('gateway', '!=', self::GATEWAY_EXISTING);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [PaymentStatus::Pending, PaymentStatus::Failed], true);
    }

    /** Not bought: the store used it before it went on sale, or was given it. */
    public function isFree(): bool
    {
        return $this->gateway === self::GATEWAY_EXISTING;
    }

    public function isRefundable(): bool
    {
        return $this->status === PaymentStatus::Paid && ! $this->isFree();
    }

    public function formattedPrice(): string
    {
        return Currency::format($this->price_paid, $this->currency);
    }
}
