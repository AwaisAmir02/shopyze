<?php

namespace App\Services\Builder;

use App\Models\BuilderDraft;
use App\Models\StorefrontSection;
use App\Services\Storefront\SectionRenderer;
use App\Services\Storefront\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;

/**
 * Renders a draft for the builder's canvas: the real storefront page, with
 * each block wrapped in an element the editor can select, drag and replace.
 * Unlike the storefront it also shows hidden and still-empty blocks.
 */
class Canvas
{
    public function __construct(
        private BlockRegistry $registry,
        private SectionRenderer $renderer,
        private Seo $seo,
    ) {
    }

    /** The whole page. */
    public function page(BuilderContext $context, BuilderDraft $draft): View
    {
        $this->seo->title('Page builder')->noindex();
        if ($context->region !== null) {
            return $this->region($context, $draft);
        }

        [$pinned, $blocks] = collect($draft->blocks)->partition(fn ($block) => $this->isPinned($block));
        $html = fn (array $block) => $this->block($draft, $block['uid']);

        $data = [
            'tenant' => app('tenant'),
            'resolvedSections' => [],
            'canvas' => [
                'pinned' => $pinned->map($html)->all(),
                'blocks' => $blocks->map($html)->all(),
                'showsFallback' => $context->page === null && ! collect($draft->blocks)->contains('is_enabled', true),
            ],
        ];

        return $context->page
            ? view('storefront.pages.show', $data + ['page' => $context->page, 'isPreview' => false])
            : view('storefront.home', $data + ['wishlistProductIds' => []]);
    }

    /** The header or footer, around the homepage as it is live. */
    private function region(BuilderContext $context, BuilderDraft $draft): View
    {
        $sections = app('tenant')->storefrontSections()->where('is_enabled', true)->get();

        return view('storefront.home', [
            'tenant' => app('tenant'),
            'resolvedSections' => $sections->isNotEmpty() ? $this->renderer->resolveMany($sections) : $this->renderer->homepageFallback(),
            'wishlistProductIds' => [],
            'regionCanvas' => [$context->region => array_map(fn ($block) => $this->block($draft, $block['uid']), $draft->blocks)],
        ]);
    }

    /** One block, in its wrapper. */
    public function block(BuilderDraft $draft, string $uid): string
    {
        $block = $draft->block($uid);
        $type = $this->registry->find($block['type']);

        return view('client.builder.canvas.block', [
            'block' => $block,
            'label' => $this->registry->label($block['type']),
            'pinned' => $this->isPinned($block),
            'html' => $type && ! $this->isSpareHero($draft, $block) ? $this->content($block, $draft->context) : '',
            'note' => match (true) {
                ! $type => 'This block type is no longer supported and isn’t shown on your store.',
                $this->isSpareHero($draft, $block) => 'Not shown: a page shows only its first visible hero.',
                default => $type->hiddenBecause() ?? 'Nothing to show yet. Select this block to set it up.',
            },
        ])->render();
    }

    private function content(array $block, string $context): string
    {
        $region = isset(BuilderContext::REGIONS[$context]) ? ['region' => $context] : [];
        $section = new StorefrontSection(['section_type' => $block['type']] + Arr::only($block, ['title', 'subtitle', 'config', 'style']));
        $resolved = $this->renderer->resolve($section);
        if (! $resolved) {
            return '';
        }

        // The canvas is a still picture of the page: no slideshows running
        // while someone edits, and a replaced block looks like a loaded one.
        $html = $this->renderer->html($resolved, ['tenant' => app('tenant'), 'wishlistProductIds' => []] + $region);

        return trim(preg_replace('#<script\b.*?</script>#is', '', $html));
    }

    private function isPinned(array $block): bool
    {
        return (bool) $this->registry->find($block['type'])?->pinned();
    }

    /** A hero other than the one the storefront shows (the first enabled one). */
    private function isSpareHero(BuilderDraft $draft, array $block): bool
    {
        if (! $this->isPinned($block)) {
            return false;
        }
        $heroes = collect($draft->blocks)->filter(fn ($b) => $this->isPinned($b));

        return ($heroes->firstWhere('is_enabled', true) ?? $heroes->first())['uid'] !== $block['uid'];
    }
}
