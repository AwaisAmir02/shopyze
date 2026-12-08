<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation rules scoped to the current tenant.
 *
 * Plain 'exists:table,id' / 'unique:table,col' rules query the raw table and
 * ignore TenantScope, so they accept or collide with OTHER stores' rows. Use
 * these for any table that has a tenant_id column.
 */
final class TenantRule
{
    /** The row must exist AND belong to the current store. */
    public static function exists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('tenant_id', self::tenantId());
    }

    /** The value must be unique within the current store only. */
    public static function unique(string $table, string $column): Unique
    {
        return Rule::unique($table, $column)->where('tenant_id', self::tenantId());
    }

    private static function tenantId(): int
    {
        if (! app()->bound('tenant')) {
            throw new \LogicException('TenantRule used outside a tenant request.');
        }

        return (int) app('tenant')->id;
    }
}
