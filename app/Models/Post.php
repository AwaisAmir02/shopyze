<?php

namespace App\Models;

use App\Support\RichText;
use App\Traits\BelongsToTenant;
use App\Traits\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A blog post at /blog/{slug}. Same slug rules, draft/published status and
 * SEO fields as a Page; the body is Trix HTML kept safe by App\Support\RichText.
 * published_at is set the first time the post is published and never changes
 * afterwards (unpublishing and republishing keeps the original date).
 */
class Post extends Model
{
    use BelongsToTenant;
    use HasUniqueSlug;

    public const STATUS_DRAFT = Page::STATUS_DRAFT;
    public const STATUS_PUBLISHED = Page::STATUS_PUBLISHED;
    public const STATUSES = Page::STATUSES;
    public const SLUG_PATTERN = Page::SLUG_PATTERN;

    public const EXCERPT_MAX = 300;
    public const PER_PAGE = 9;

    protected $fillable = [
        'tenant_id',
        'author_id',
        'title',
        'slug',
        'status',
        'excerpt',
        'body',
        'featured_image',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if ($post->status === self::STATUS_PUBLISHED && $post->published_at === null) {
                $post->published_at = now();
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /** Newest first by first-publication date; id breaks ties. */
    public function scopeLatestPublished(Builder $query): Builder
    {
        return $query->published()->orderByDesc('published_at')->orderByDesc('id');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /** The excerpt if written, else the start of the body as plain text. */
    public function excerptText(int $limit = 180): string
    {
        return $this->excerpt !== null && trim($this->excerpt) !== ''
            ? trim($this->excerpt)
            : RichText::plainText(RichText::sanitize($this->body), $limit);
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->title;
    }

    public function seoDescription(): ?string
    {
        return $this->meta_description ?: (\Illuminate\Support\Str::limit($this->excerptText(), 155) ?: null);
    }

    public function authorName(): ?string
    {
        return $this->author?->name;
    }
}
