<?php

namespace App\Models;

use App\Services\Sales\ProductType;
use App\Support\Currency;
use App\Traits\HasProductType;
use Illuminate\Database\Eloquent\Model;

/** The price of something stores can buy, set by the super admin. Every ProductType has its own subclass. */
class ProductListing extends Model
{
    use HasProductType;

    public const TYPE = null;

    protected $table = 'product_listings';

    protected $fillable = ['product_key', 'price', 'currency', 'is_for_sale'];

    protected $attributes = ['price' => 0, 'currency' => 'PKR', 'is_for_sale' => false];

    protected $casts = [
        'product_type' => ProductType::class,
        'price' => 'decimal:2',
        'is_for_sale' => 'boolean',
    ];

    public function formattedPrice(): string
    {
        return Currency::format($this->price, $this->currency);
    }
}
