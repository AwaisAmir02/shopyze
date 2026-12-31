<?php

namespace App\Models;

use App\Support\RichText;
use App\Support\Search;
use App\Support\TenantUploads;
use App\Support\VideoEmbed;
use App\Traits\BelongsToTenant;
use App\Traits\HasStock;
use App\Traits\HasTags;
use App\Traits\HasUniqueSlug;
use App\Services\Companies\CompanyPrices;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToTenant, HasTags, HasUniqueSlug;
    use HasStock {
        getStockQtyAttribute as private ownStock;
    }

    public const SLUG_PATTERN = Page::SLUG_PATTERN;

    public const PHYSICAL = 'physical';

    /** Booked for a time with a member of staff instead of sent; it has no stock and no variants. */
    public const SERVICE = 'service';

    /** A fixed set of other products at a price of its own. It has no stock itself: selling one takes its products out of stock. */
    public const BUNDLE = 'bundle';

    public const TYPES = [self::PHYSICAL => 'Physical product', self::BUNDLE => 'Bundle of products', self::SERVICE => 'Service, by appointment'];

    protected $attributes = ['product_type' => self::PHYSICAL];

    /** Months between two orders of a product sold as a subscription (ProductSubscription). */
    public const REPEATS = [1 => 'Every month', 3 => 'Every 3 months'];

    public const MAX_SPECIFICATIONS = 50;
    public const MAX_SHORT_DESCRIPTION = 300;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'slug',
        'product_type',
        'duration_minutes',
        'repeat_months',
        'repeat_is_flexible',
        'short_description',
        'description',
        'specifications',
        'video_url',
        'video_path',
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
        'duration_minutes' => 'integer',
        'repeat_months' => 'integer',
        'repeat_is_flexible' => 'boolean',
        'is_featured' => 'boolean',
        'specifications' => 'array',
        'rating_avg' => 'float',
        'rating_count' => 'integer',
    ];

    /** The file of its video goes with it. */
    protected static function booted(): void
    {
        static::deleted(fn (self $product) => self::deleteVideoFile($product->video_path));
    }

    /** Unless another product shows it too: a copy has the video of the original. */
    public static function deleteVideoFile(?string $path): void
    {
        if ($path && self::where('video_path', $path)->doesntExist()) {
            TenantUploads::delete($path);
        }
    }

    /** The store's price, or that of the company the shopper buys for (CompanyPrices). */
    protected function price(): Attribute
    {
        return Attribute::get(fn ($price) => $price === null ? null : CompanyPrices::current()?->of($this->id) ?? $this->asDecimal($price, 2));
    }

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

    /** Who does this service. */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(ClientUser::class, 'product_staff')->orderBy('client_users.id');
    }

    public function isService(): bool
    {
        return $this->product_type === self::SERVICE;
    }

    public function isBundle(): bool
    {
        return $this->product_type === self::BUNDLE;
    }

    /** Goods with a stock of their own. */
    public function isPhysical(): bool
    {
        return $this->product_type === self::PHYSICAL;
    }

    /** What is in it, for a bundle. */
    public function bundleItems(): HasMany
    {
        return $this->hasMany(BundleItem::class, 'bundle_id')->orderBy('id');
    }

    /** The bundles this product is in. */
    public function inBundles(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'bundle_items', 'product_id', 'bundle_id')->distinct();
    }

    /** A bundle can be sold as often as the scarcest of its products allows. */
    public function getStockQtyAttribute(): int
    {
        if (! $this->isBundle()) {
            return $this->ownStock();
        }
        $this->loadMissing('bundleItems.product.variants', 'bundleItems.variant');

        return (int) $this->bundleItems->map->enoughFor()->min();
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** In this category or one under it, as the category's page shows them. */
    public function scopeInCategory($query, int $id): void
    {
        $query->whereIn('category_id', Category::withDescendants([$id]));
    }

    /** What a shopper sees counts, not the HTML around it. */
    public static function shortDescriptionRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            if (is_string($value) && ($length = mb_strlen(RichText::plainText($value))) > self::MAX_SHORT_DESCRIPTION) {
                $fail('The short description has ' . $length . ' characters. It can have up to ' . self::MAX_SHORT_DESCRIPTION . '.');
            }
        };
    }

    /** By name, SKU or tag, or the SKU of one of its options. */
    public function scopeSearch($query, string $text): void
    {
        $like = Search::contains($text);
        $query->where(fn ($q) => $q->whereAny(['name', 'sku', 'tags'], 'like', $like)->orWhereHas('variants', fn ($q) => $q->where('sku', 'like', $like)));
    }

    /** By customers who bought it. The approved ones are counted in rating_avg and rating_count. */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function isNew(): bool
    {
        return $this->created_at && $this->created_at->gt(now()->subDays(7));
    }

    /** Both descriptions are rich text (App\Support\RichText). The long one as one line of plain text; may be empty. */
    public function plainDescription(): string
    {
        return RichText::plainText($this->description);
    }

    /** The short description as one line, or the long one of a product without; may be empty. */
    public function summary(): string
    {
        return RichText::plainText($this->short_description) ?: $this->plainDescription();
    }

    /** The address of the player for a YouTube or Vimeo video. */
    public function videoEmbedUrl(): ?string
    {
        $video = VideoEmbed::parse($this->video_url);

        return $video ? VideoEmbed::embedUrl($video) : null;
    }

    /** <title> text of the product's page. */
    public function seoTitle(): string
    {
        return $this->name;
    }

    /** <meta name="description"> of the product's page. */
    public function seoDescription(): string
    {
        return $this->summary() ?: ($this->isService() ? 'Book' : 'Buy') . " {$this->name} at " . app('tenant')->name . '.';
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

    /** On sale, and this few left: the page may say to hurry. */
    public const FEW_LEFT = 5;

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
