<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * One block of the homepage, of a CMS page, or of the store's header or footer
 * (region). section_type names its Block
 * (App\Services\Builder\Blocks), which defines what config holds.
 */
class StorefrontSection extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'page_id',
        'region',
        'section_type',
        'title',
        'subtitle',
        'is_enabled',
        'sort_order',
        'config',
        'style',
    ];

    /** The CMS page this section belongs to; null = the homepage, header or footer. */
    public function page(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** The homepage's sections: in no page, header or footer. */
    public function scopeOnHomepage($query): void
    {
        $query->whereNull('page_id')->whereNull('region');
    }

    protected $casts = [
        'is_enabled' => 'boolean',
        'sort_order' => 'integer',
        'config' => 'array',
        'style' => 'array',
    ];

    /**
     * Give a freshly-provisioned tenant a working (not blank) homepage:
     * a disabled hero slider ready to customize, and an enabled "New
     * Arrivals" carousel so the store never looks broken on day one -
     * even before the owner has added any content of their own.
     *
     * Called from both provisioning paths (self-service /signup and the
     * central admin's manual tenant creation) with the tenant already
     * bound in the container, matching how Category/Product/etc. are
     * seeded alongside it.
     */
    public static function seedDefaultsForCurrentTenant(): void
    {
        static::create([
            'section_type' => 'hero_slider',
            'title' => null,
            'subtitle' => null,
            'is_enabled' => false,
            'sort_order' => 0,
            'config' => ['slides' => [[
                'image_url' => '',
                'heading' => 'Welcome to Our Store',
                'subheading' => 'Discover our latest collection',
                'cta_text' => 'Shop Now',
                'cta_link' => '/',
            ]]],
        ]);

        static::create([
            'section_type' => 'product_carousel',
            'title' => 'New Arrivals',
            'subtitle' => null,
            'is_enabled' => true,
            'sort_order' => 1,
            'config' => ['source' => 'new_arrivals', 'limit' => 8],
        ]);
    }
}
