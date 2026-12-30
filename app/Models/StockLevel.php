<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How many of a product, or of one of its variants, are at a location. No row means none. */
class StockLevel extends Model
{
    public $timestamps = false;

    protected $fillable = ['location_id', 'product_id', 'variant_id', 'qty'];

    protected $casts = ['qty' => 'integer'];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** What shoppers can buy: the goods at the store's default location. */
    public function scopeForSale(Builder $query): void
    {
        $query->whereIn('location_id', fn ($q) => $q->select('id')->from('locations')->where('is_default', true));
    }

    /** The product's own number for sale, to sort a list of products by. */
    public static function ofEachProduct(string $select = 'qty'): Builder
    {
        return self::forSale()->selectRaw($select)->whereNull('variant_id')->whereColumn('product_id', 'products.id');
    }
}
