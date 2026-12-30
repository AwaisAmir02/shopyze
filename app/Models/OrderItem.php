<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'variant_id',
        'qty',
        'price',
        'components',
    ];

    protected $casts = [
        'qty' => 'integer',
        'price' => 'decimal:2',
        'components' => 'array',
    ];

    /** "Wool Scarf (Color: Red)" */
    public function label(): string
    {
        return ($this->product?->name ?? 'Deleted Product') . ($this->variant ? " ({$this->variant->name}: {$this->variant->value})" : '');
    }

    /** What to put in the parcel for a bundle: ["2 × Wool Scarf (Color: Red)"]. */
    public function contents(): array
    {
        return array_map(fn ($part) => $part['qty'] * $this->qty . " × {$part['name']}", $this->components ?? []);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
