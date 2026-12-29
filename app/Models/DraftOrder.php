<?php

namespace App\Models;

use App\Support\Currency;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An order the store is still putting together. It becomes an Order with App\Services\Orders\OrderWriter. */
class DraftOrder extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'name', 'email', 'phone', 'address', 'country_code', 'cart', 'discount', 'shipping_method_id', 'total', 'currency_code', 'note'];

    protected $casts = ['cart' => 'array', 'discount' => 'decimal:2', 'total' => 'decimal:2'];

    public function shippingMethod(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class);
    }

    public function money(float|string $amount): string
    {
        return Currency::format($amount, $this->currency_code);
    }
}
