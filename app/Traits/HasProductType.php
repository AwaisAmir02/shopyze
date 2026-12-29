<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

/**
 * For models that share a table, one per kind of product. A model with a TYPE
 * reads and creates only rows of that type; one without sees them all.
 *
 * To look across stores, leave out TenantScope by name: withoutGlobalScopes()
 * would drop the type as well.
 */
trait HasProductType
{
    public static function bootHasProductType(): void
    {
        if (static::TYPE === null) {
            return;
        }

        static::addGlobalScope('product_type', fn (Builder $query) => $query->where($query->getModel()->getTable() . '.product_type', static::TYPE));
        static::creating(fn (self $model) => $model->product_type = static::TYPE);
    }
}
