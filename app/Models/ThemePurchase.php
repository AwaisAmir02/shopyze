<?php

namespace App\Models;

use App\Services\Payments\PaymentStatus;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A store's purchase of a theme. The store owns the theme while it is paid. */
class ThemePurchase extends Model
{
    use BelongsToTenant;

    /** The gateway of a free purchase: the store used the theme before it went on sale. */
    public const GATEWAY_EXISTING = 'existing';

    protected $fillable = [
        'tenant_id', 'tenant_slug', 'theme_key', 'price_paid', 'currency',
        'status', 'gateway', 'gateway_reference',
    ];

    protected $casts = [
        'price_paid' => 'decimal:2',
        'status' => PaymentStatus::class,
    ];

    /** Not known to be paid. A failed one counts: at some gateways the owner can try again on the same payment. */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Failed]);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [PaymentStatus::Pending, PaymentStatus::Failed], true);
    }

    /** Not bought: the store already used the theme when it went on sale. */
    public function isFree(): bool
    {
        return $this->gateway === self::GATEWAY_EXISTING;
    }
}
