<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class StorefrontSection extends Model
{
    use BelongsToTenant;

    public const TYPES = [
        'hero_slider',
        'product_carousel',
        'category_showcase',
        'tabbed_product_group',
        'testimonials',
        'image_gallery',
        'text_block',
        'image_text',
        'video',
        'divider',
        'seo_block',
    ];

    /** Human labels for the type picker. */
    public const TYPE_LABELS = [
        'hero_slider' => 'Hero slider',
        'product_carousel' => 'Product carousel',
        'category_showcase' => 'Category showcase',
        'tabbed_product_group' => 'Tabbed product group',
        'testimonials' => 'Testimonials',
        'image_gallery' => 'Image gallery',
        'text_block' => 'Text (rich text)',
        'image_text' => 'Image with text',
        'video' => 'Video (YouTube / Vimeo)',
        'divider' => 'Divider / spacer',
        'seo_block' => 'SEO content block',
    ];

    protected $fillable = [
        'tenant_id',
        'page_id',
        'section_type',
        'title',
        'subtitle',
        'is_enabled',
        'sort_order',
        'config',
    ];

    /** The CMS page this section belongs to; null = the homepage. */
    public function page(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    protected $casts = [
        'is_enabled' => 'boolean',
        'sort_order' => 'integer',
        'config' => 'array',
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
