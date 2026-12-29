<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use App\Traits\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use BelongsToTenant, HasUniqueSlug;

    /** Same URL rule as pages: lowercase letters, digits, single hyphens. */
    public const SLUG_PATTERN = Page::SLUG_PATTERN;

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'image_path',
        'parent_id',
        'is_featured_in_nav',
        'nav_badge',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'is_featured_in_nav' => 'boolean',
    ];

    /** A category created without a slug gets one from its name, unique in its store. */
    protected static function booted(): void
    {
        static::creating(function (Category $category) {
            if (blank($category->slug)) {
                $category->slug = static::uniqueSlug((string) $category->name, null, $category->tenant_id);
            }
        });
    }

    /** Site path of the category's listing, e.g. "/category/shoes". */
    public function path(): string
    {
        return '/category/' . $this->slug;
    }

    /** <title> text: the SEO title if set, else the category's name. */
    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->name;
    }

    /** <meta name="description"> of the category's listing. */
    public function seoDescription(): string
    {
        return $this->meta_description ?: "Shop {$this->name} at " . app('tenant')->name . '.';
    }

    /** Absolute URL of the category's listing on the host being browsed. */
    public function url(): string
    {
        return route('storefront.catalog.category', $this->slug);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * The given categories with all those under them, of the current store.
     *
     * @return list<int>
     */
    public static function withDescendants(array $ids): array
    {
        $under = static::query()->pluck('parent_id', 'id')->mapToGroups(fn ($parent, $id) => [(int) $parent => $id]);
        $all = [];
        for ($queue = array_map('intval', $ids); $queue; ) {
            $id = array_shift($queue);
            if (! in_array($id, $all, true)) {
                $all[] = $id;
                array_push($queue, ...$under->get($id, []));
            }
        }

        return $all;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
