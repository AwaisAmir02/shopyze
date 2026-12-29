<?php

namespace App\Services\Storefront;

use App\Models\Product;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockRegistry;
use App\Services\Builder\Blocks\Regions\RegionBlock;
use App\Services\Builder\BlockStyle;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Turns StorefrontSection rows (homepage or page sections) into HTML, using
 * each section type's Block (App\Services\Builder\Blocks). The homepage and
 * CMS pages both go through here and through storefront/sections/list.blade.php,
 * so a section looks and behaves the same wherever it is placed.
 */
class SectionRenderer
{
    public function __construct(private BlockRegistry $blocks)
    {
    }

    /**
     * @param  Collection<int, StorefrontSection>  $sections  enabled sections, in order
     * @return list<array{type: string, title: ?string, subtitle: ?string, style: ?array, data: array}>
     */
    public function resolveMany(Collection $sections): array
    {
        return $sections->map(fn ($section) => $this->resolve($section))->filter()->values()->all();
    }

    /** @return array<string, list<array>> "header" and "footer" => resolved sections, if the owner arranged them */
    public function regions(): array
    {
        return StorefrontSection::whereNotNull('region')->where('is_enabled', true)->orderBy('sort_order')->orderBy('id')->get()
            ->groupBy('region')->map(fn ($sections) => $this->resolveMany($sections))->all();
    }

    /**
     * One section with the data its view needs. Null for an unrecognized type
     * (so a stray or legacy value never 500s the page) and for a section with
     * nothing to show.
     */
    public function resolve(StorefrontSection $section): ?array
    {
        $data = $this->blocks->find($section->section_type)?->resolve($section);

        return $data === null ? null : [
            'type' => $section->section_type,
            'title' => $section->title,
            'subtitle' => $section->subtitle,
            'style' => $section->style,
            'data' => $data,
        ];
    }

    /** Render one resolved section. $context: tenant, wishlistProductIds, and region when it is in the header or footer. */
    public function html(array $resolved, array $context): HtmlString
    {
        $block = $this->blocks->find($resolved['type']);

        $html = new HtmlString(view($block->view(), $block->props($resolved, $context))->render());
        if (isset($context['region']) && ! $block instanceof RegionBlock) {
            // The header and footer are as wide as the screen; the page's own width is up to each part.
            $html = new HtmlString("<div class=\"max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4\">{$html}</div>");
        }

        return BlockStyle::apply($block, $resolved['style'] ?? null, $html);
    }

    /** The section shown full-width above the content (a hero), if any. */
    public function pinned(array $resolvedSections): ?array
    {
        return collect($resolvedSections)->first(fn ($section) => $this->isPinned($section));
    }

    public function isPinned(array $resolved): bool
    {
        return (bool) $this->blocks->find($resolved['type'])?->pinned();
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
