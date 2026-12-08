<?php

namespace App\Services\Domains;

use App\Models\ActivityLog;
use App\Models\Domain;
use App\Models\Plan;
use App\Models\Tenant;
use App\Rules\CustomDomainName;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Attach, verify and remove a store's custom domains.
 *
 * A custom domain is created PENDING with a random token. It routes to the
 * store only after verify() finds a TXT record at
 * _shopyze-verify.<domain> whose value equals the token - proof the store
 * controls the domain's DNS. Until then IdentifyTenantMiddleware ignores it.
 */
class CustomDomains
{
    public function __construct(private TxtRecordResolver $resolver)
    {
    }

    /**
     * Validation rules for a custom-domain input. Validate the NORMALIZED
     * value (Domain::normalize). Uniqueness is deliberately platform-wide, not
     * per tenant: one hostname can only ever route to one store.
     */
    public static function rules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            'max:253',
            new CustomDomainName(),
            Rule::unique('domains', 'domain'),
        ];
    }

    /**
     * Fail validation unless the plan includes custom domains.
     *
     * @throws ValidationException
     */
    public static function assertPlanAllows(?Plan $plan, string $field = 'custom_domain'): void
    {
        if (! $plan || ! $plan->custom_domain_allowed) {
            throw ValidationException::withMessages([
                $field => 'The ' . ($plan?->name ?? 'selected') . ' plan does not include custom domains.',
            ]);
        }
    }

    /**
     * Create a pending custom domain for the tenant. $host must already be
     * normalized and validated with rules().
     */
    public function add(Tenant $tenant, string $host): Domain
    {
        $domain = Domain::create([
            'tenant_id' => $tenant->id,
            'domain' => $host,
            'type' => Domain::TYPE_CUSTOM,
            'is_primary' => false,
            'verification_token' => self::newToken(),
            'verified_at' => null,
        ]);

        $this->log($tenant, 'domain.added', "Added custom domain {$host} (pending DNS verification)", $domain);

        return $domain;
    }

    /**
     * Look up the TXT record and mark the domain verified when it carries the
     * token. Returns whether the domain is verified afterwards. Subdomains and
     * already-verified domains return true without a lookup.
     */
    public function verify(Domain $domain): bool
    {
        if ($domain->isVerified()) {
            return true;
        }

        if (! $domain->isCustom() || ! $domain->verification_token) {
            return false;
        }

        $found = false;
        foreach ($this->resolver->lookup($domain->verificationRecordName()) as $value) {
            if (hash_equals($domain->verification_token, trim($value, " \t\n\r\0\x0B\""))) {
                $found = true;
                break;
            }
        }

        if (! $found) {
            return false;
        }

        $domain->forceFill(['verified_at' => now()])->save();

        $this->log($domain->tenant, 'domain.verified', "Verified custom domain {$domain->domain}", $domain);

        return true;
    }

    /**
     * Detach a custom domain. The platform subdomain can't be removed here:
     * the <slug>.<CENTRAL_DOMAIN> fallback would keep serving it anyway.
     */
    public function remove(Domain $domain): void
    {
        if (! $domain->isCustom()) {
            throw new \LogicException('Only custom domains can be removed.');
        }

        $tenant = $domain->tenant;
        $host = $domain->domain;
        $domain->delete();

        $this->log($tenant, 'domain.removed', "Removed custom domain {$host}", $tenant);
    }

    public static function newToken(): string
    {
        return 'shopyze-' . Str::lower(Str::random(32));
    }

    /**
     * ActivityLog fills tenant_id from the bound tenant; bind the domain's
     * store just for the write and restore whatever was bound before.
     */
    private function log(?Tenant $tenant, string $action, string $description, $subject): void
    {
        $previous = app()->bound('tenant') ? app('tenant') : null;

        if ($tenant) {
            app()->instance('tenant', $tenant);
        }

        try {
            ActivityLog::log($action, $description, $subject);
        } finally {
            $previous ? app()->instance('tenant', $previous) : app()->forgetInstance('tenant');
        }
    }
}
