<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * The stores of one owner. Each keeps its own address, data, staff and
 * subscription, and has an Owner account of its own for that owner. The
 * primary store pays the full price of its plan, the others get a discount
 * (Subscription::$discount_percent).
 */
class Organization extends Model
{
    public const MAX_STORES = 10;

    protected $fillable = [
        'name',
        'owner_name',
        'owner_email',
        'primary_tenant_id',
    ];

    /** Oldest first. */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class)->orderBy('id');
    }

    public function primaryTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'primary_tenant_id');
    }

    /** The Owner account in each of the stores, whichever store this is asked in. */
    public function owners(): Builder
    {
        return ClientUser::withoutGlobalScopes()->role('Owner', 'client')->whereIn('tenant_id', Tenant::where('organization_id', $this->id)->select('id'));
    }

    /**
     * The owner chose a new password in one store: from now on it is the one
     * for all of them. Browsers that were to be remembered have to sign in again.
     */
    public function sharePasswordOf(ClientUser $owner): void
    {
        // A plain update, because the model would hash the hash again or refuse it.
        $this->owners()->whereKeyNot($owner->id)->update(['password' => $owner->password, 'remember_token' => Str::random(60)]);
    }
}
