<?php

namespace App\Models;

use App\Support\Search;
use App\Traits\BelongsToTenant;
use App\Traits\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToTenant, HasUniqueSlug;

    public const SLUG_PATTERN = Page::SLUG_PATTERN;
    public const MAX_TAGS = 20;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'compare_at_price',
        'sku',
        'stock_qty',
        'status',
        'is_featured',
        'tags',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'stock_qty' => 'integer',
        'is_featured' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order', 'asc');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** "Summer,cotton , summer" => "Summer, cotton"; null for none. */
    public static function cleanTags(?string $tags): ?string
    {
        return collect(preg_split('/[,\n]/', (string) $tags))
            ->map(fn ($tag) => trim(preg_replace('/\s+/u', ' ', $tag)))->filter(fn ($tag) => $tag !== '')
            ->unique(fn ($tag) => mb_strtolower($tag))->join(', ') ?: null;
    }

    public static function tagRules(): array
    {
        return ['nullable', 'string', function ($attribute, $value, $fail) {
            $tags = explode(', ', (string) self::cleanTags($value));
            if (count($tags) > self::MAX_TAGS || max(array_map(mb_strlen(...), $tags)) > 40) {
                $fail('A product can have at most ' . self::MAX_TAGS . ' tags of up to 40 letters each.');
            }
        }];
    }

    /** @return array<int, string> */
    public function tagList(): array
    {
        return $this->tags ? explode(', ', $this->tags) : [];
    }

    /** By name, SKU or tag. */
    public function scopeSearch($query, string $text): void
    {
        $query->whereAny(['name', 'sku', 'tags'], 'like', Search::contains($text));
    }

    public function scopeWithTag($query, string $tag): void
    {
        $query->whereRaw("CONCAT(', ', tags, ', ') LIKE ?", ['%, ' . addcslashes($tag, '%_\\') . ', %']);
    }

    public function averageRating(): ?float
    {
        $avg = $this->testimonials()->whereNotNull('rating')->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function reviewCount(): int
    {
        return $this->testimonials()->whereNotNull('rating')->count();
    }

    public function isNew(): bool
    {
        return $this->created_at && $this->created_at->gt(now()->subDays(7));
    }

    /** The description as one line of plain text; may be empty. */
    public function plainDescription(): string
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->description)));
    }

    /** <title> text of the product's page. */
    public function seoTitle(): string
    {
        return $this->name;
    }

    /** <meta name="description"> of the product's page. */
    public function seoDescription(): string
    {
        return $this->plainDescription() ?: "Buy {$this->name} at " . app('tenant')->name . '.';
    }

    /**
     * How many a shopper can buy. A product with variants is sold only as one
     * of them, so its stock is theirs and its own stock_qty doesn't count.
     */
    public function availableStock(): int
    {
        return (int) ($this->variants->isNotEmpty() ? $this->variants->sum('stock_qty') : $this->stock_qty);
    }

    /** The most one bag line can hold: a line is a single variant. */
    public function maxPerLine(): int
    {
        return (int) ($this->variants->isNotEmpty() ? $this->variants->max('stock_qty') : $this->stock_qty);
    }

    public function hasDiscount(): bool
    {
        return $this->compare_at_price !== null && $this->compare_at_price > $this->price;
    }

    public function discountPercent(): int
    {
        if (!$this->hasDiscount()) {
            return 0;
        }

        return (int) round((($this->compare_at_price - $this->price) / $this->compare_at_price) * 100);
    }
}
