<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Goods a customer wants to send back. Its status is changed by App\Services\Orders\Returns. */
class OrderReturn extends Model
{
    use BelongsToTenant;

    public const REQUESTED = 'requested';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const REFUNDED = 'refunded';

    /** These still wait for the store. */
    public const OPEN = [self::REQUESTED, self::APPROVED];

    protected $fillable = ['tenant_id', 'order_id', 'status', 'requested_by', 'items', 'reason', 'note', 'refund_amount', 'restocked'];

    protected $casts = ['items' => 'array', 'refund_amount' => 'decimal:2', 'restocked' => 'boolean'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return list<array{item: OrderItem, qty: int}> what is sent back */
    public function lines(): array
    {
        $items = $this->order->items->keyBy('id');

        return array_values(array_filter(array_map(
            fn ($line) => ($item = $items->get($line['order_item_id'])) ? ['item' => $item, 'qty' => (int) $line['qty']] : null,
            $this->items
        )));
    }
}
