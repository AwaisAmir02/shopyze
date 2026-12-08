<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One link in a navigation Menu. It targets a Page, Category or Product by
 * id, or a raw URL. It is either top-level (parent_id null) or nested one
 * level under a top-level item, which then renders as a dropdown.
 */
class MenuItem extends Model
{
    use BelongsToTenant;

    public const TYPE_PAGE = 'page';
    public const TYPE_CATEGORY = 'category';
    public const TYPE_PRODUCT = 'product';
    public const TYPE_URL = 'url';

    public const TYPES = [
        self::TYPE_PAGE => 'Page',
        self::TYPE_CATEGORY => 'Category',
        self::TYPE_PRODUCT => 'Product',
        self::TYPE_URL => 'Custom link',
    ];

    /**
     * Allowed custom-link forms: http(s) URLs, site-relative paths ("/cart",
     * not protocol-relative "//host"), #anchors, mailto: and tel:. Rejects
     * javascript:, data: and anything else.
     */
    public const URL_PATTERN = '~^(?:https?://[^\s]+|/(?!/)[^\s]*|#[^\s]*|mailto:[^\s]+|tel:[+0-9().\s-]+)$~i';

    protected $fillable = [
        'tenant_id', 'menu_id', 'parent_id', 'type', 'label',
        'page_id', 'category_id', 'product_id', 'url', 'sort_order',
    ];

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

    /** The linked record's current name, or null for a custom link or a deleted target. */
    public function targetName(): ?string
    {
        return match ($this->type) {
            self::TYPE_PAGE => $this->page?->title,
            self::TYPE_CATEGORY => $this->category?->name,
            self::TYPE_PRODUCT => $this->product?->name,
            default => null,
        };
    }

    /** True when the page/category/product this item pointed at was deleted. */
    public function targetMissing(): bool
    {
        return $this->type !== self::TYPE_URL && $this->targetName() === null;
    }

    /** Label shown to shoppers: the custom label, else the target's live name. */
    public function displayLabel(): string
    {
        return $this->label ?: ($this->targetName() ?? ($this->type === self::TYPE_URL ? $this->url : '(deleted)'));
    }
}
