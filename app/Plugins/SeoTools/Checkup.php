<?php

namespace App\Plugins\SeoTools;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\SeoMeta;
use App\Models\StorefrontSection;
use App\Plugins\PluginRegistry;
use App\Plugins\StorePlugins;
use App\Services\Builder\BuilderContext;
use Illuminate\Database\Eloquent\Model;

/**
 * Looks through the current store for things its owner can improve for
 * search engines and shared links. It reads what is saved, on demand: no
 * page is opened and nothing is stored. Pages shoppers can't open and pages
 * hidden from search are left out.
 *
 * A finding is ['name' => which page, 'note' => ?string, 'url' => where to fix it].
 */
class Checkup
{
    /** What usually fits in a search result. The store's name comes after it and may be cut. */
    public const TITLE_LENGTH = 60;

    /** @var array<string, SeoMeta> "type:id" => what was chosen for the page */
    private array $meta = [];

    public function __construct(private StorePlugins $plugins, private PluginRegistry $registry, private OwnLinks $links)
    {
    }

    /** @return array<string, list<array{name: string, note: ?string, url: string}>> check => findings */
    public function run(): array
    {
        $this->meta = SeoMeta::all()->keyBy(fn (SeoMeta $meta) => "{$meta->subject_type}:{$meta->subject_id}")->all();
        $findings = ['descriptions' => [], 'titles' => [], 'images' => [], 'alts' => $this->imagesWithoutAlt(), 'links' => $this->links->broken()];

        $hasFallbackImage = app('tenant')->logo_path
            || $this->plugins->settings($this->registry->find('seo-tools'))['share_image'];

        foreach ($this->pages() as $subject) {
            $type = SearchAppearance::type($subject);
            $meta = $this->meta["{$type}:{$subject->getKey()}"] ?? null;
            if ($meta?->noindex) {
                continue;
            }
            $name = self::name($subject);
            $textUrl = self::textUrl($type, $subject);

            if (! $this->hasDescription($type, $subject, $meta)) {
                $findings['descriptions'][] = ['name' => $name, 'note' => null, 'url' => $textUrl];
            }
            $title = (SearchAppearance::hasText($type) ? $meta?->title : null) ?: $subject->seoTitle();
            if (mb_strlen($title) > self::TITLE_LENGTH) {
                $findings['titles'][] = ['name' => $name, 'note' => mb_strlen($title) . ' letters', 'url' => $textUrl];
            }
            if (! $hasFallbackImage && ! $meta?->image && ! $this->hasOwnImage($type, $subject)) {
                $findings['images'][] = ['name' => $name, 'note' => null, 'url' => self::appearanceUrl($type, $subject)];
            }
        }

        return $findings;
    }

    /** @return iterable<Model> every page of the store that search engines may list */
    private function pages(): iterable
    {
        yield app('tenant');
        yield from Category::orderBy('name')->get();
        yield from Page::published()->with('sections')->orderBy('title')->get();
        yield from Post::published()->orderBy('title')->get();
        yield from Product::where('status', 'active')->with('category:id,image_path')->withExists('images')->orderBy('name')->lazy(200);
    }

    /** Whether someone wrote one: "Buy X at Y", which the app makes up, doesn't count. */
    private function hasDescription(string $type, Model $subject, ?SeoMeta $meta): bool
    {
        return trim((string) match ($type) {
            'product' => $meta?->description ?: $subject->plainDescription(),
            'category' => $subject->meta_description,
            SearchAppearance::HOME => $meta?->description ?: $subject->seoDescription(),
            default => $subject->seoDescription(),
        }) !== '';
    }

    private function hasOwnImage(string $type, Model $subject): bool
    {
        return (bool) match ($type) {
            'product' => $subject->images_exists || $subject->category?->image_path,
            'category' => $subject->image_path,
            'post' => $subject->featured_image,
            default => false,
        };
    }

    /** Images in page sections that have a box for a description, left empty. */
    private function imagesWithoutAlt(): array
    {
        $findings = [];
        foreach (self::liveSections() as $section) {
            $config = $section->config ?? [];
            $empty = match ($section->section_type) {
                'image', 'image_text' => (int) (! empty($config['image_url']) && blank($config['alt'] ?? null)),
                'image_gallery' => count(array_filter($config['images'] ?? [], fn ($image) => ! empty($image['image_url']) && blank($image['caption'] ?? null))),
                'columns' => collect($config['columns'] ?? [])->flatMap(fn ($column) => $column['items'] ?? [])
                    ->filter(fn ($item) => ($item['kind'] ?? '') === 'image' && blank($item['alt'] ?? null))->count(),
                default => 0,
            };
            if ($empty) {
                $findings[] = ['name' => self::placeOf($section), 'note' => $empty === 1 ? '1 image' : "{$empty} images", 'url' => self::builderUrl($section)];
            }
        }

        return $findings;
    }

    /** @return iterable<StorefrontSection> the sections shoppers see, homepage first */
    public static function liveSections(): iterable
    {
        return StorefrontSection::with('page')->where('is_enabled', true)->orderBy('page_id')->orderBy('sort_order')->get()
            ->filter(fn (StorefrontSection $section) => $section->page_id === null || $section->page?->isPublished());
    }

    public static function placeOf(StorefrontSection $section): string
    {
        return $section->page->title ?? 'Homepage';
    }

    public static function builderUrl(StorefrontSection $section): string
    {
        $context = $section->page ? BuilderContext::forPage($section->page) : BuilderContext::fromKey('home');

        return route('client.builder.show', $context->key);
    }

    private static function name(Model $subject): string
    {
        return SearchAppearance::type($subject) === SearchAppearance::HOME ? 'Homepage' : ($subject->title ?? $subject->name);
    }

    /** Where the page's title and description are typed. */
    private static function textUrl(string $type, Model $subject): string
    {
        return match ($type) {
            'category' => route('client.categories.edit', $subject),
            'page' => route('client.pages.edit', $subject),
            'post' => route('client.posts.edit', $subject),
            default => self::appearanceUrl($type, $subject),
        };
    }

    private static function appearanceUrl(string $type, Model $subject): string
    {
        return route('client.plugins.seo-tools.search-appearance.edit', [$type, $subject->getKey()]);
    }
}
