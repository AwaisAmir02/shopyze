<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** Goods that were moved from one location to another. */
class StockTransfer extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $fillable = ['tenant_id', 'product_id', 'item', 'from_name', 'to_name', 'qty', 'by_name', 'note'];
}
