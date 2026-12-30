<?php

namespace App\Services\Builder;

use App\Models\Page;
use App\Plugins\PluginRegistry;
use App\Services\Builder\Blocks\Block;

/** The section types a store can use, in the order they are offered: the app's own, then those of its plugins. */
class BlockRegistry
{
    /** @var list<class-string<Block>> */
    private const BLOCKS = [
        Blocks\Regions\AnnouncementBlock::class,
        Blocks\Regions\HeaderMainBlock::class,
        Blocks\Regions\HeaderMenuBlock::class,
        Blocks\Regions\OfferStripBlock::class,
        Blocks\Regions\FooterMainBlock::class,
        Blocks\Regions\FooterBottomBlock::class,
        Blocks\HeroSliderBlock::class,
        Blocks\ProductCarouselBlock::class,
        Blocks\CategoryShowcaseBlock::class,
        Blocks\CategoryGridBlock::class,
        Blocks\TabbedProductGroupBlock::class,
        Blocks\TestimonialsBlock::class,
        Blocks\ImageGalleryBlock::class,
        Blocks\TextBlock::class,
        Blocks\RichColumnsBlock::class,
        Blocks\MulticolumnBlock::class,
        Blocks\FaqBlock::class,
        Blocks\ImageBlock::class,
        Blocks\ImageTextBlock::class,
        Blocks\ColumnsBlock::class,
        Blocks\ButtonBlock::class,
        Blocks\VideoBlock::class,
        Blocks\CountdownBlock::class,
        Blocks\NewsletterBlock::class,
        Blocks\BlogPostsBlock::class,
        Blocks\MapBlock::class,
        Blocks\CustomHtmlBlock::class,
        Blocks\DividerBlock::class,
        Blocks\SeoBlock::class,
    ];

    /** @var array<string, Block> */
    private array $blocks = [];

    public function __construct(PluginRegistry $plugins)
    {
        foreach (self::BLOCKS as $class) {
            $block = new $class();
            $this->blocks[$block->type()] = $block;
        }
        // Of every plugin, on or off: a section of one that is off is still in
        // the store's pages. The block itself knows whether it can be used.
        foreach ($plugins->all() as $plugin) {
            foreach ($plugin->blocks() as $block) {
                $this->blocks[$block->type()] = $block;
            }
        }
    }

    /** @return array<string, Block> type => block */
    public function all(): array
    {
        return $this->blocks;
    }

    /** Null for a type that no longer exists, so a stray row never breaks a page. */
    public function find(?string $type): ?Block
    {
        return $this->blocks[$type] ?? null;
    }

    /** @return array<string, Block> the blocks that can be added to this page (null = the homepage) */
    public function allowedOn(?Page $page): array
    {
        return array_filter($this->blocks, fn (Block $block) => $block->allowedIn(null) && $block->allowedOn($page));
    }

    /** @return array<string, Block> the blocks that can be added to what is being built */
    public function allowedIn(BuilderContext $context): array
    {
        return $context->region === null ? $this->allowedOn($context->page)
            : array_filter($this->blocks, fn (Block $block) => $block->allowedIn($context->region));
    }

    /** @return array<string, Block> those of allowedOn() that the section form can edit */
    public function withForm(?Page $page): array
    {
        return array_filter($this->allowedOn($page), fn (Block $block) => $block->hasForm());
    }

    public function label(string $type): string
    {
        return $this->find($type)?->label() ?? str_replace('_', ' ', ucfirst($type));
    }
}
