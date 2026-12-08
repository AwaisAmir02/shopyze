<?php

namespace App\Models;

use App\Support\RichText;
use App\Traits\BelongsToTenant;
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
     * of the page's first non-empty text block.
     */
    public function seoDescription(): ?string
    {
        if ($this->meta_description) {
            return $this->meta_description;
        }

        foreach ($this->sections as $section) {
            if ($section->is_enabled && $section->section_type === 'text_block' && ! RichText::isBlank($section->config['html'] ?? '')) {
                $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(
                    str_replace(['<br>', '<br />', '</div>', '</p>', '</li>', '</h2>'], ' ', $section->config['html'])
                ))));

                return Str::limit($text, 155);
            }
        }

        return null;
    }

    /**
     * A slug derived from $title that no other page of the current store
     * uses (pages are tenant-scoped), e.g. "about-us", "about-us-2".
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title), 90, '') ?: 'page';
        $slug = $base;
        $n = 2;

        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
