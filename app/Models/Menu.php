<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A store's navigation menu for one location of the storefront: the header
 * (also shown in the menu drawer) or the footer. A menu has up to MAX_DEPTH
 * levels of items. To add a location, name it here and render it in the layout.
 */
class Menu extends Model
{
    use BelongsToTenant;

    public const LOCATION_HEADER = 'header';

    public const LOCATION_FOOTER = 'footer';

    public const LOCATIONS = [self::LOCATION_HEADER => 'Header menu', self::LOCATION_FOOTER => 'Footer menu'];

    public const MAX_DEPTH = 3;

    protected $fillable = ['tenant_id', 'location', 'name'];

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Top-level items, in order, with the items below them and all targets loaded. */
    public function tree(): Collection
    {
        $all = $this->items()->with('page', 'category', 'product', 'post')->get();
        $below = $all->groupBy(fn ($item) => (string) $item->parent_id);
        $all->each(fn ($item) => $item->setRelation('children', $below->get((string) $item->id, new Collection())));

        return $below->get('', new Collection());
    }

    /** The current store's menu for $location, created empty if missing. */
    public static function forLocation(string $location = self::LOCATION_HEADER): self
    {
        return static::firstOrCreate(['location' => $location], ['name' => self::LOCATIONS[$location] ?? ucfirst($location)]);
    }
}
