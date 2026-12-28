<?php

namespace App\Models;

use App\Services\Builder\BuilderContext;
use App\Support\RichText;
use App\Traits\BelongsToTenant;
use App\Traits\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A merchant-editable storefront page at /pages/{slug}. Its body is an
 * ordered list of StorefrontSection rows (page_id = this page), rendered by
 * the same SectionRenderer as the homepage. Draft pages 404 for shoppers.
 */
class Page extends Model
{
    use BelongsToTenant;
    use HasUniqueSlug;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_PUBLISHED];

    /** Lowercase words joined by single hyphens, e.g. "shipping-policy". */
    public const SLUG_PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

    /** Page width on the storefront. */
    public const LAYOUT_STANDARD = 'standard';
    public const LAYOUT_FULL = 'full';
    public const LAYOUTS = [
        self::LAYOUT_STANDARD => 'Standard (narrow reading column)',
        self::LAYOUT_FULL => 'Full width (same as the homepage)',
    ];

    protected $fillable = [
        'tenant_id',
        'title',
        'slug',
        'status',
        'layout',
        'meta_title',
        'meta_description',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Sections go with the page (FK cascade); so does its builder draft.
        static::deleted(fn (Page $page) => BuilderDraft::where('context', BuilderContext::forPage($page)->key)->delete());
    }

    public function sections(): HasMany
    {
        return $this->hasMany(StorefrontSection::class)->orderBy('sort_order');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /** <title> text: the SEO title if set, else the page title. */
    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->title;
    }

    /**
     * <meta name="description">: the SEO description if set, else the start
     * of the page's first text block that has any text.
     */
    public function seoDescription(): ?string
    {
        if ($this->meta_description) {
            return $this->meta_description;
        }

        foreach ($this->sections as $section) {
            if ($section->is_enabled && $section->section_type === 'text_block'
                && ($text = RichText::plainText($section->config['html'] ?? '', 155)) !== '') {
                return $text;
            }
        }

        return null;
    }
}
