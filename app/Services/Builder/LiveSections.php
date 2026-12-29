<?php

namespace App\Services\Builder;

use App\Models\StorefrontSection;
use App\Services\Builder\Blocks\Regions\RegionBlock;
use Illuminate\Support\Arr;

/** Converts between live storefront_sections rows and draft blocks. */
class LiveSections
{
    public function __construct(private BlockRegistry $registry)
    {
    }

    /** The live sections as blocks; for a header or footer that was never arranged, the standard one. */
    public function blocks(BuilderContext $context): array
    {
        if ($context->region !== null && $context->sections()->doesntExist()) {
            return $this->standard($context);
        }

        return $this->pinnedFirst($context->sections()->get()->map($this->toBlock(...))->all());
    }

    /**
     * Make the live sections match $blocks. A block whose row still exists
     * updates that row, so section ids survive a publish; other blocks get a
     * new row, and rows without a block are deleted. Unchanged rows are not
     * touched. Call it inside a transaction.
     *
     * @param  bool  $restoreIds  recreate deleted rows under their old id (undo)
     * @return array $blocks with every id filled in
     */
    public function replace(BuilderContext $context, array $blocks, bool $restoreIds = false): array
    {
        $existing = $context->sections()->lockForUpdate()->get()->keyBy('id');
        $new = array_map(fn ($block) => ['id' => null] + $block, $blocks);
        if ($context->region !== null && $this->fingerprint($new) === $this->fingerprint($this->standard($context))) {
            // Back to the standard header or footer, which has no rows.
            StorefrontSection::whereKey($existing->keys()->all())->delete();

            return $new;
        }
        $kept = [];

        foreach ($blocks as $order => $block) {
            $section = in_array($block['id'], $kept, true) ? null : $existing->get($block['id']);

            if ($section && $this->fingerprint([$this->toBlock($section)]) === $this->fingerprint([$block])) {
                $section->update(['sort_order' => $order]);
            } else {
                $values = [
                    'section_type' => $block['type'],
                    'sort_order' => $order,
                    'style' => $block['style'] ?: null,
                ] + Arr::only($block, ['title', 'subtitle', 'is_enabled', 'config']);

                if ($section) {
                    $section->update($values);
                } else {
                    $section = new StorefrontSection($values + ['page_id' => $context->page?->id, 'region' => $context->region]);
                    if ($restoreIds && $block['id'] && ! StorefrontSection::withoutGlobalScopes()->whereKey($block['id'])->exists()) {
                        $section->id = $block['id'];
                    }
                    $section->save();
                }
            }

            $kept[] = $blocks[$order]['id'] = $section->id;
        }

        StorefrontSection::whereKey($existing->keys()->diff($kept)->all())->delete();

        return $blocks;
    }

    /** Equal for lists that show the same content in the same order. */
    public function fingerprint(array $blocks): string
    {
        return md5(json_encode(array_map(function (array $block) {
            $block = Arr::only($block, ['id', 'type', 'title', 'subtitle', 'is_enabled', 'config', 'style']);
            $block['config'] = $block['config'] ?: null;
            $block['style'] = $block['style'] ?: null;

            return $this->sortKeys($block);
        }, array_values($blocks))));
    }

    /** MySQL's JSON type reorders object keys, so their order means nothing. The order of a list does. */
    private function sortKeys(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn ($item) => is_array($item) ? $this->sortKeys($item) : $item, $value);
    }

    /** The pinned block (hero) shows above the rest wherever it is stored, so it is listed first. */
    public function pinnedFirst(array $blocks): array
    {
        [$pinned, $rest] = collect($blocks)
            ->partition(fn ($block) => $this->registry->find($block['type'])?->pinned());

        return [...$pinned, ...$rest];
    }

    /** The uid a live section has in a draft started from it. */
    public static function uid(StorefrontSection $section): string
    {
        return 's' . $section->id;
    }

    /** The parts of the standard header or footer, as the layout shows them without any rows. */
    private function standard(BuilderContext $context): array
    {
        $parts = array_filter($this->registry->allowedIn($context), fn ($block) => $block instanceof RegionBlock);

        return array_values(array_map(fn (RegionBlock $block) => [
            'uid' => 'd-' . $block->type(),
            'id' => null,
            'type' => $block->type(),
            'title' => null,
            'subtitle' => null,
            'is_enabled' => $block->shownByDefault(),
            'config' => $block->defaults(),
            'style' => null,
        ], $parts));
    }

    private function toBlock(StorefrontSection $section): array
    {
        return [
            'uid' => self::uid($section),
            'id' => $section->id,
            'type' => $section->section_type,
            'title' => $section->title,
            'subtitle' => $section->subtitle,
            'is_enabled' => $section->is_enabled,
            'config' => $section->config ?? [],
            'style' => $section->style,
        ];
    }
}
