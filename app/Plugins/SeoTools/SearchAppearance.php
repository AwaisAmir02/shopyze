<?php

namespace App\Plugins\SeoTools;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\SeoMeta;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;

/**
 * How single pages of the current store look in search results and when
 * shared: a title and description, a share image, and whether search engines
 * may list them. A page is known by the record it shows (its "subject"); the
 * homepage's is the store itself.
 */
class SearchAppearance
{
    public const HOME = 'home';

    /** Type => model. The homepage and products have no title and description of their own elsewhere. */
    public const TYPES = [
        self::HOME => Tenant::class,
        'product' => Product::class,
        'category' => Category::class,
        'page' => Page::class,
        'post' => Post::class,
    ];

    /** Types whose title and description are typed here; the others have them on their own edit screens. */
    private const WITH_TEXT = [self::HOME, 'product'];

    /** @var array<int, array<string, true>> tenant id => "type:id" of its hidden pages */
    private array $hidden = [];

    public static function type(Model $subject): string
    {
        return array_search($subject::class, self::TYPES, true);
    }

    public static function hasText(string $type): bool
    {
        return in_array($type, self::WITH_TEXT, true);
    }

    /** The page's address on the store. */
    public static function path(Model $subject): string
    {
        return match (self::type($subject)) {
            self::HOME => '/',
            'product' => '/product/' . $subject->slug,
            'category' => $subject->path(),
            'page' => '/pages/' . $subject->slug,
            'post' => '/blog/' . $subject->slug,
        };
    }

    /** The current store's record of this type, or null. The homepage has one: the store. */
    public function find(string $type, int $id): ?Model
    {
        if ($type === self::HOME) {
            return $id === app('tenant')->id ? app('tenant') : null;
        }

        return self::TYPES[$type]::find($id);
    }

    /** What was chosen for the page; an empty SeoMeta when nothing was. */
    public function for(Model $subject): SeoMeta
    {
        return SeoMeta::firstOrNew($this->keys($subject));
    }

    /** @param array{title?: ?string, description?: ?string, image?: ?string, noindex?: bool} $values */
    public function save(Model $subject, array $values): void
    {
        $meta = $this->for($subject)->fill($values);
        $isEmpty = ! $meta->title && ! $meta->description && ! $meta->image && ! $meta->noindex;

        $isEmpty ? $this->forget($subject) : $meta->save();
        $this->hidden = [];
    }

    public function forget(Model $subject): void
    {
        SeoMeta::where($this->keys($subject))->delete();
    }

    /** Whether the owner hid the page from search engines. One query per request, however many pages are asked about. */
    public function isHidden(Model $subject): bool
    {
        $this->hidden[app('tenant')->id] ??= SeoMeta::where('noindex', true)->get(['subject_type', 'subject_id'])
            ->mapWithKeys(fn (SeoMeta $meta) => ["{$meta->subject_type}:{$meta->subject_id}" => true])->all();

        return isset($this->hidden[app('tenant')->id][self::type($subject) . ':' . $subject->getKey()]);
    }

    private function keys(Model $subject): array
    {
        return [
            'tenant_id' => $subject instanceof Tenant ? $subject->id : $subject->tenant_id,
            'subject_type' => self::type($subject),
            'subject_id' => $subject->getKey(),
        ];
    }
}
