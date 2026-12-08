<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A store's navigation menu for one location of the storefront. Only the
 * header menu (also shown in the menu drawer) exists today.
 */
class Menu extends Model
{
    use BelongsToTenant;

    public const LOCATION_HEADER = 'header';

    public const LOCATIONS = [self::LOCATION_HEADER => 'Header menu'];

    protected $fillable = ['tenant_id', 'location', 'name'];

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Top-level items, in order, with their children and targets loaded. */
    public function tree()
    {
        $with = ['page', 'category', 'product', 'post'];

        return $this->items()->whereNull('parent_id')
            ->with(array_merge($with, ['children' => fn ($q) => $q->with($with)]))
            ->get();
    }

    /** The current store's menu for $location, created empty if missing. */
    public static function forLocation(string $location = self::LOCATION_HEADER): self
    {
        return static::firstOrCreate(['location' => $location], ['name' => self::LOCATIONS[$location] ?? ucfirst($location)]);
    }
}
