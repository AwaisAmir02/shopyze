<?php

namespace App\Services\Builder;

use App\Models\Page;
use App\Models\StorefrontSection;
use Illuminate\Database\Eloquent\Builder;

/**
 * What is being built: the homepage ("home"), the store's "header" or
 * "footer", or a CMS page ("page:12"). The
 * rest of the builder only knows this object, so another kind of page needs a
 * new key here and nowhere else.
 */
final class BuilderContext
{
    public const HOME = 'home';

    /** Route pattern for a context key. */
    public const PATTERN = 'home|header|footer|page:[0-9]+';

    /** Parts around every page; the same strings are stored in storefront_sections.region. */
    public const REGIONS = ['header' => 'Header', 'footer' => 'Footer'];

    private function __construct(public readonly string $key, public readonly ?Page $page, public readonly ?string $region = null)
    {
    }

    /** 404s for a page that doesn't exist in the current store. */
    public static function fromKey(string $key): self
    {
        if ($key === self::HOME) {
            return new self($key, null);
        }
        if (isset(self::REGIONS[$key])) {
            return new self($key, null, $key);
        }

        abort_unless(preg_match('/^page:([0-9]+)$/', $key, $match) === 1, 404);

        return self::forPage(Page::findOrFail((int) $match[1]));
    }

    public static function forPage(Page $page): self
    {
        return new self('page:' . $page->id, $page);
    }

    /** Where a live section is. */
    public static function forSection(StorefrontSection $section): self
    {
        return $section->page ? self::forPage($section->page) : self::fromKey($section->region ?? self::HOME);
    }

    public function name(): string
    {
        return $this->page?->title ?? self::REGIONS[$this->region] ?? 'Homepage';
    }

    /** The live sections, in display order. */
    public function sections(): Builder
    {
        return StorefrontSection::where('page_id', $this->page?->id)->where('region', $this->region)->orderBy('sort_order')->orderBy('id');
    }
}
