<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A hostname that routes to a tenant: either the platform-issued subdomain
 * (<slug>.<CENTRAL_DOMAIN>, trusted, verified on creation) or a merchant's
 * custom domain, which only routes once DNS ownership is proven via a TXT
 * record at _shopyze-verify.<domain> (see App\Services\Domains\CustomDomains).
 */
class Domain extends Model
{
    public const TYPE_SUBDOMAIN = 'subdomain';
    public const TYPE_CUSTOM = 'custom';

    /** DNS label prefixed to the domain for the ownership TXT record. */
    public const VERIFY_RECORD_PREFIX = '_shopyze-verify';

    protected $fillable = [
        'tenant_id',
        'domain',
        'type',
        'is_primary',
        'verification_token',
        'verified_at',
        'last_checked_at',
    ];

    protected $hidden = [
        'verification_token',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'verified_at' => 'datetime',
        'last_checked_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** Only domains allowed to route to their tenant. */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->whereNotNull('verified_at');
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function isCustom(): bool
    {
        return $this->type === self::TYPE_CUSTOM;
    }

    /** The TXT record name the owner must create, e.g. "_shopyze-verify.mystore.com". */
    public function verificationRecordName(): string
    {
        return self::VERIFY_RECORD_PREFIX . '.' . $this->domain;
    }

    /**
     * Canonical form of user-entered domain text: lowercase, no scheme, path,
     * port, surrounding whitespace or trailing dot. "https://Shop.Com:443/x"
     * becomes "shop.com".
     */
    public static function normalize(?string $input): string
    {
        $value = strtolower(trim((string) $input));
        $value = preg_replace('#^[a-z][a-z0-9+.-]*://#', '', $value);
        $value = preg_replace('#[/?\#].*$#', '', $value);
        $value = preg_replace('#:\d+$#', '', $value);

        return rtrim($value, '.');
    }
}
