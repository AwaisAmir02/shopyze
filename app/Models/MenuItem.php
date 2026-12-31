<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One link in a navigation Menu. It targets a Page, Category, Product or Post by
 * id, or a raw URL; a heading has no link. It is top-level (parent_id null) or
 * below another item, up to Menu::MAX_DEPTH levels. In the header the items
 * below a top-level one are its dropdown, in the footer they are its column. A
 * category with show_subcategories has its subcategories there by itself.
 */
class MenuItem extends Model
{
    use BelongsToTenant;

    public const TYPE_PAGE = 'page';
    public const TYPE_CATEGORY = 'category';
    public const TYPE_PRODUCT = 'product';
    public const TYPE_URL = 'url';
    public const TYPE_POST = 'blog_post';
    public const TYPE_HEADING = 'heading';

    public const TYPES = [
        self::TYPE_PAGE => 'Page',
        self::TYPE_CATEGORY => 'Category',
        self::TYPE_PRODUCT => 'Product',
        self::TYPE_POST => 'Blog post',
        self::TYPE_URL => 'Custom link',
        self::TYPE_HEADING => 'Heading (no link)',
    ];

    /** Types with no record behind them: they need a label of their own. */
    public const WITHOUT_TARGET = [self::TYPE_URL, self::TYPE_HEADING];

    /**
     * Allowed custom-link forms: http(s) URLs, site-relative paths ("/cart",
     * not protocol-relative "//host"), #anchors, mailto: and tel:. Rejects
     * javascript:, data: and anything else.
     */
    public const URL_PATTERN = '~^(?:https?://[^\s]+|/(?!/)[^\s]*|#[^\s]*|mailto:[^\s]+|tel:[+0-9().\s-]+)$~i';

    protected $fillable = [
        'tenant_id', 'menu_id', 'parent_id', 'type', 'label',
        'page_id', 'category_id', 'product_id', 'post_id', 'url', 'sort_order', 'show_subcategories',
    ];

    protected $casts = ['show_subcategories' => 'boolean'];

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** The linked record's current name, or null for a custom link or a deleted target. */
    public function targetName(): ?string
    {
        return match ($this->type) {
            self::TYPE_PAGE => $this->page?->title,
            self::TYPE_CATEGORY => $this->category?->name,
            self::TYPE_PRODUCT => $this->product?->name,
            self::TYPE_POST => $this->post?->title,
            default => null,
        };
    }

    /** How many levels this item takes up: 1 for an item with nothing below it. */
    public function height(): int
    {
        return 1 + (int) $this->children->max(fn ($child) => $child->height());
    }

    /** How many items are below this one, at any level. */
    public function countBelow(): int
    {
        return $this->children->sum(fn ($child) => 1 + $child->countBelow());
    }

    /** True when the page/category/product/post this item pointed at was deleted. */
    public function targetMissing(): bool
    {
        return ! in_array($this->type, self::WITHOUT_TARGET, true) && $this->targetName() === null;
    }

    /** Label shown to shoppers: the custom label, else the target's live name. */
    public function displayLabel(): string
    {
        return $this->label ?: ($this->targetName() ?? ($this->type === self::TYPE_URL ? $this->url : '(deleted)'));
    }
}
