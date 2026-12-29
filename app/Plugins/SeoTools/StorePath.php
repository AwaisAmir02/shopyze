<?php

namespace App\Plugins\SeoTools;

use App\Models\Tenant;
use App\Support\TenantUrl;
use Illuminate\Http\Request;

/** The one way an address on a store is written in redirects and broken links: "/category/old-shoes". */
class StorePath
{
    public const MAX_LENGTH = 500;

    /** The path a visitor asked for, or null for one that can't be stored. */
    public static function ofRequest(Request $request): ?string
    {
        return self::normalize($request->getPathInfo());
    }

    /** Decoded, without a query, #part or closing slash. Null when it isn't a path on the store. */
    public static function normalize(string $path): ?string
    {
        $path = rawurldecode(preg_replace('/[?#].*$/s', '', $path));
        if (! str_starts_with($path, '/') || str_starts_with($path, '//')
            || ! mb_check_encoding($path, 'UTF-8') || preg_match('/[\x00-\x1f\x7f\\\\]/', $path)) {
            return null;
        }
        $path = '/' . trim($path, '/');

        return mb_strlen($path) <= self::MAX_LENGTH ? $path : null;
    }

    /** What the owner typed or pasted: a full address on one of the store's own hosts becomes a path. */
    public static function fromInput(string $input, Tenant $tenant): string
    {
        $input = trim($input);
        $host = preg_match('#^https?://#i', $input) ? strtolower((string) parse_url($input, PHP_URL_HOST)) : '';
        $own = [TenantUrl::canonicalHost($tenant), ...$tenant->domains()->pluck('domain')->all()];

        if ($host === '' || ! in_array($host, $own, true)) {
            return $input;
        }

        $rest = preg_replace('#^https?://[^/?\#]*#i', '', $input);

        return str_starts_with($rest, '/') ? $rest : '/' . $rest;
    }
}
