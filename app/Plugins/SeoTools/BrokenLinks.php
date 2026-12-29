<?php

namespace App\Plugins\SeoTools;

use App\Models\SeoBrokenLink;
use Illuminate\Support\Facades\DB;

/**
 * Addresses of the current store that visitors asked for and that have no
 * page: the address and how often, nothing about the visitor.
 */
class BrokenLinks
{
    /** Per store. When full, the least used address makes room for a new one. */
    public const MAX_ENTRIES = 500;

    /**
     * Not worth an owner's time: what bots probe for, files (a page address
     * has no extension, except on old sites), and shoppers' private pages.
     */
    private const IGNORED = '~
        /\. | ^/(wp|wordpress|xmlrpc|cgi-bin|vendor|phpmyadmin|pma|mysql|boaform|actuator|telescope|_)
        | ^/(admin|cart|checkout|account|wishlist|login|logout|register|forgot-password|reset-password|newsletter|storage|build)(/|$)
        | \.(?!html?$|pdf$)[a-z0-9]{1,10}$
    ~ix';

    public function record(string $path): void
    {
        if (preg_match(self::IGNORED, $path)) {
            return;
        }

        $seen = ['hits' => DB::raw('hits + 1'), 'last_seen_at' => now()];
        if (SeoBrokenLink::where('path', $path)->update($seen)) {
            return;
        }

        $full = SeoBrokenLink::count() - self::MAX_ENTRIES + 1;
        if ($full > 0) {
            SeoBrokenLink::orderBy('hits')->orderBy('last_seen_at')->orderBy('id')->limit($full)->delete();
        }
        // Two visitors may be first at the same moment: the second one counts up.
        SeoBrokenLink::upsert([['tenant_id' => app('tenant')->id, 'path' => $path, 'hits' => 1, 'last_seen_at' => now()]], ['tenant_id', 'path'], $seen);
    }

    public function forget(string $path): void
    {
        SeoBrokenLink::where('path', $path)->delete();
    }
}
