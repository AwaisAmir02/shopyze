<?php

namespace App\Models;

use App\Support\Currency;
use Illuminate\Database\Eloquent\Model;

/** The price of a theme (a key of config/themes.php), set by the super admin. */
class ThemeListing extends Model
{
    protected $fillable = ['theme_key', 'price', 'currency', 'is_for_sale'];

    protected $attributes = ['price' => 0, 'currency' => 'PKR', 'is_for_sale' => false];

    protected $casts = [
        'price' => 'decimal:2',
        'is_for_sale' => 'boolean',
    ];

    public function formattedPrice(): string
    {
        return Currency::format($this->price, $this->currency);
    }
}
