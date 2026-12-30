<?php

namespace App\Models;

use App\Services\Inventory\Stock;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Goods the store orders from a supplier. When they arrive they are added to the stock of a location. */
class PurchaseOrder extends Model
{
    use BelongsToTenant;

    public const DRAFT = 'draft';

    public const ORDERED = 'ordered';

    public const RECEIVED = 'received';

    public const STATUSES = [self::DRAFT => 'Draft', self::ORDERED => 'Ordered', self::RECEIVED => 'Received'];

    protected $fillable = ['tenant_id', 'number', 'supplier_id', 'supplier_name', 'location_id', 'status', 'expected_on', 'note', 'ordered_at', 'received_at'];

    protected $casts = ['expected_on' => 'date', 'ordered_at' => 'datetime', 'received_at' => 'datetime'];

    protected $attributes = ['status' => self::DRAFT];

    protected static function booted(): void
    {
        // Counted for each store. Making one holds the store, so that two at once don't get the same number.
        static::creating(function (self $order) {
            Tenant::whereKey($order->tenant_id)->lockForUpdate()->first();
            $order->number ??= 1 + (int) self::withoutGlobalScopes()->where('tenant_id', $order->tenant_id)->max('number');
        });
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->orderBy('id');
    }

    /** "PO-0012" */
    public function name(): string
    {
        return 'PO-' . str_pad((string) $this->number, 4, '0', STR_PAD_LEFT);
    }

    public function isReceived(): bool
    {
        return $this->status === self::RECEIVED;
    }

    public function total(): float
    {
        return round($this->items->sum(fn ($item) => $item->qty * $item->cost), 2);
    }

    /**
     * The goods are here: they go into the stock of the location, once.
     *
     * @return bool false when that was done already
     * @throws ValidationException when a line or the location is no longer there; nothing is changed then
     */
    public function receive(): bool
    {
        return DB::transaction(function () {
            $order = self::lockForUpdate()->findOrFail($this->id);
            if ($order->status !== self::ORDERED) {
                return false;
            }
            $items = $order->items()->with('product.variants', 'variant')->get();
            if ($gone = $items->reject->isThere()->pluck('name')->all()) {
                throw ValidationException::withMessages(['items' => 'No longer among your products: ' . implode(', ', $gone) . '. Take it out of this purchase order first.']);
            }
            if (! $order->location) {
                throw ValidationException::withMessages(['location_id' => 'Choose where the goods go, and save.']);
            }
            // In one order everywhere, as orders do (OrderWriter).
            foreach ($items->sortBy([['product_id', 'asc'], ['variant_id', 'asc']]) as $item) {
                Stock::adjust($order->location, $item->product, $item->variant, $item->qty);
            }
            $order->update(['status' => self::RECEIVED, 'received_at' => now()]);
            ActivityLog::log('purchase_order.received', "Received {$order->name()} from {$order->supplier_name} at {$order->location->name}", $order);
            $this->refresh();

            return true;
        });
    }
}
