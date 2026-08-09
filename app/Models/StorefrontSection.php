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
        'seo_block',
    ];

    protected $fillable = [
        'tenant_id',
        'section_type',
        'title',
        'subtitle',
        'is_enabled',
        'sort_order',
        'config',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'sort_order' => 'integer',
        'config' => 'array',
    ];
}
