<?php

namespace App\Services\Storefront;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Product;
use App\Models\StorefrontSection;
use App\Models\Testimonial;
use App\Support\RichText;
use App\Support\VideoEmbed;
use Illuminate\Support\Collection;

/**
 * Turns StorefrontSection rows (homepage or page sections) into the data
 * their storefront Blade components render. The homepage and CMS pages both
 * go through here and through storefront/sections/list.blade.php, so a
 * section looks and behaves the same wherever it is placed.
 */
class SectionRenderer
{
    /**
     * @param  Collection<int, StorefrontSection>  $sections  enabled sections, in order
     * @return list<array{type: string, title: ?string, subtitle: ?string, data: array}>
     */
    public function resolveMany(Collection $sections): array
    {
        return $sections->map(fn ($section) => $this->resolve($section))->filter()->values()->all();
    }

    /**
     * Turn one section's type + config into the data its matching Blade
     * component needs. Returns null for an unrecognized type (so a stray or
     * legacy value never 500s the page) and for an empty text block.
     */
    public function resolve(StorefrontSection $section): ?array
    {
        $config = $section->config ?? [];

        $data = match ($section->section_type) {
            'hero_slider' => ['slides' => $config['slides'] ?? []],
            'product_carousel' => ['products' => $this->carouselProducts($config)],
            'category_showcase' => ['items' => $this->showcaseItems($config)],
            'tabbed_product_group' => ['tabs' => $this->tabbedGroups($config)],
            'testimonials' => ['testimonials' => Testimonial::latest()->take($config['limit'] ?? 6)->get()],
            'image_gallery' => ['images' => $config['images'] ?? []],
            // Sanitized on save too; again here so rows written by any other
            // path (seeders, imports, older code) are safe to print raw.
            'text_block' => RichText::isBlank($html = RichText::sanitize($config['html'] ?? '')) ? null : ['html' => $html],
            'image_text' => $this->imageText($config, $section->title),
            'video' => ($src = VideoEmbed::embedUrl($config)) ? ['src' => $src, 'provider' => $config['provider'], 'caption' => $config['caption'] ?? null] : null,
            'divider' => [
                'style' => ($config['style'] ?? 'line') === 'space' ? 'space' : 'line',
                'size' => in_array($config['size'] ?? 'md', ['sm', 'md', 'lg'], true) ? $config['size'] ?? 'md' : 'md',
            ],
            'seo_block' => [],
            default => null,
        };

        if ($data === null) {
            return null;
        }

        return [
            'type' => $section->section_type,
            'title' => $section->title,
            'subtitle' => $section->subtitle,
            'data' => $data,
        ];
    }

    /** Null when there is nothing to show (no image, text or heading). */
    private function imageText(array $config, ?string $title): ?array
    {
        $html = RichText::sanitize($config['html'] ?? '');
        $html = RichText::isBlank($html) ? '' : $html;
        $image = (string) ($config['image_url'] ?? '');
        $buttonUrl = (string) ($config['button_url'] ?? '');
        $buttonLabel = (string) ($config['button_label'] ?? '');

        if ($image === '' && $html === '' && ! $title) {
            return null;
        }

        return [
            'image_url' => $image,
            'alt' => (string) ($config['alt'] ?? ''),
            'html' => $html,
            'image_position' => ($config['image_position'] ?? 'left') === 'right' ? 'right' : 'left',
            // Re-checked here so a stored javascript: link can never render.
            'button' => $buttonLabel !== '' && preg_match(MenuItem::URL_PATTERN, $buttonUrl)
                ? ['label' => $buttonLabel, 'url' => $buttonUrl]
                : null,
        ];
    }

    private function carouselProducts(array $config)
    {
        $limit = (int) ($config['limit'] ?? 8);
        $source = $config['source'] ?? 'new_arrivals';

        $query = Product::where('status', 'active')->with(['images', 'category', 'variants']);

        match ($source) {
            'featured' => $query->where('is_featured', true),
            'best_seller' => $query->withSum('orderItems as total_sold', 'qty')->orderByDesc('total_sold'),
            'category' => $config['category_id'] ? $query->where('category_id', $config['category_id']) : null,
            default => null,
        };

        if ($source !== 'best_seller') {
            $query->orderBy('created_at', 'desc');
        }

        return $query->take($limit)->get();
    }

    private function showcaseItems(array $config): array
    {
        $items = [];

        foreach ($config['items'] ?? [] as $item) {
            $category = !empty($item['category_id']) ? Category::find($item['category_id']) : null;
            if ($category) {
                $items[] = [
                    'category' => $category,
                    'label' => $item['override_label'] ?? null,
                    'image' => $item['override_image_url'] ?? null,
                ];
            }
        }

        return $items;
    }

    private function tabbedGroups(array $config): array
    {
        $tabs = [];

        foreach ($config['tabs'] ?? [] as $tab) {
            if (empty($tab['category_id'])) {
                continue;
            }

            $products = Product::where('status', 'active')
                ->where('category_id', $tab['category_id'])
                ->with(['images', 'category', 'variants'])
                ->orderBy('created_at', 'desc')
                ->take((int) ($tab['limit'] ?? 8))
                ->get();

            $tabs[] = [
                'label' => $tab['tab_label'] ?: 'Tab',
                'category_id' => $tab['category_id'],
                // "See more": the category's page, or all products if it was deleted.
                'url' => Category::find($tab['category_id'])?->url() ?? route('storefront.catalog.index'),
                'products' => $products,
            ];
        }

        return $tabs;
    }

    /**
     * A tenant with zero configured sections (before Phase 6's
     * onboarding defaults exist, or a fresh signup) still gets a
     * working homepage rather than a blank one.
     */
    public function homepageFallback(): array
    {
        $newArrivals = Product::where('status', 'active')
            ->with(['images', 'category', 'variants'])
            ->orderBy('created_at', 'desc')
            ->take(8)->get();

        if ($newArrivals->isEmpty()) {
            return [];
        }

        return [[
            'type' => 'product_carousel',
            'title' => 'New Arrivals',
            'subtitle' => null,
            'data' => ['products' => $newArrivals],
        ]];
    }
}
