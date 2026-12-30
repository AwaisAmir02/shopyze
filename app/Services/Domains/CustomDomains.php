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
    public static function assertPlanAllows(?Plan $plan, string $field = 'custom_domain', string $errorBag = 'default'): void
    {
        if (! $plan || ! $plan->custom_domain_allowed) {
            throw ValidationException::withMessages([
                $field => 'The ' . ($plan?->name ?? 'selected') . ' plan does not include custom domains.',
            ])->errorBag($errorBag);
        }
    }

    /**
     * Human explanation of a failed check(), naming the record looked up and
     * what DNS returned, so the owner can tell "not created / not propagated
     * yet" from "created with the wrong value".
     *
     * @param  list<string>  $found
     */
    public static function failureMessage(Domain $domain, array $found): string
    {
        $record = $domain->verificationRecordName();

        if ($found === []) {
            return "Not verified yet: no TXT record found at {$record}. If you just added it, DNS changes can take up to a few hours to propagate - try again later.";
        }

        $shown = implode(', ', array_map(fn ($v) => '"' . Str::limit($v, 60) . '"', array_slice($found, 0, 3)));

        return "Not verified: the TXT record at {$record} has {$shown}, which does not match this domain's verification value.";
    }

    /** A domain that another store named but never proved to be theirs is free again after a week. */
    public static function releaseStale(string $host): void
    {
        Domain::where('domain', $host)->where('type', Domain::TYPE_CUSTOM)->whereNull('verified_at')->where('created_at', '<', now()->subWeek())
            ->when(app()->bound('tenant'), fn ($q) => $q->where('tenant_id', '!=', app('tenant')->id))->delete();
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
        return $this->check($domain)['verified'];
    }

    /**
     * Same as verify(), also returning the TXT values found at
     * _shopyze-verify.<domain> so a failed check can show what DNS answered.
     *
     * @return array{verified: bool, found: list<string>}
     */
    public function check(Domain $domain): array
    {
        if ($domain->isVerified()) {
            return ['verified' => true, 'found' => []];
        }

        if (! $domain->isCustom() || ! $domain->verification_token) {
            return ['verified' => false, 'found' => []];
        }

        $found = array_map(
            fn (string $value) => trim($value, " \t\n\r\0\x0B\""),
            $this->resolver->lookup($domain->verificationRecordName())
        );

        $matched = false;
        foreach ($found as $value) {
            if (hash_equals($domain->verification_token, $value)) {
                $matched = true;
                break;
            }
        }

        $domain->forceFill([
            'last_checked_at' => now(),
            'verified_at' => $matched ? now() : null,
        ])->save();

        if ($matched) {
            $this->log($domain->tenant, 'domain.verified', "Verified custom domain {$domain->domain}", $domain);
        }

        return ['verified' => $matched, 'found' => $found];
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
