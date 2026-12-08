<?php

namespace App\Rules;

use App\Models\Domain;
use App\Support\TenantUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A merchant-owned hostname that may be attached to a store as a custom
 * domain. Validates the normalized value (see Domain::normalize()):
 *
 * - a real public hostname: 2+ dot-separated labels of letters, digits and
 *   hyphens (no leading/trailing hyphen), alphabetic or punycode TLD,
 *   max 253 chars - so no IPs, "localhost" or single labels;
 * - NOT the platform's central domain or anything under it. Those hosts are
 *   platform-issued store subdomains; letting a store claim
 *   "other.<central>" would hijack another store's address.
 *
 * Global uniqueness is a separate Rule::unique('domains', 'domain').
 */
class CustomDomainName implements ValidationRule
{
    private const LABEL = '(?!-)[a-z0-9-]{1,63}(?<!-)';
    private const TLD = '(?:[a-z]{2,63}|xn--[a-z0-9-]{1,59})';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $host = Domain::normalize(is_string($value) ? $value : '');

        $pattern = '/^(?:' . self::LABEL . '\.)+' . self::TLD . '$/';

        if ($host === '' || strlen($host) > 253 || ! preg_match($pattern, $host)) {
            $fail('Enter a valid domain name, for example mystore.com or shop.mystore.com.');
            return;
        }

        $central = TenantUrl::centralDomain();
        if ($host === $central || str_ends_with($host, '.' . $central)) {
            $fail("Addresses on {$central} are platform subdomains and can't be added as a custom domain.");
        }
    }
}
