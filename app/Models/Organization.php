<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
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

    /** When the primary store leaves the plans that allow more stores, the oldest of the others takes its place. */
    public function storeChangedPlan(Tenant $store, ?Plan $from, Plan $to): void
    {
        if ($store->id === $this->primary_tenant_id && $from?->allows_extra_stores && ! $to->allows_extra_stores) {
            $next = $this->tenants()->whereKeyNot($store->id)->first();
            $next && $this->makePrimary($next);
        }
    }

    /** One store alone is no organization and pays the full price; and without its primary store it gets another one. */
    public function storeWasDeleted(): void
    {
        DB::transaction(function () {
            $stores = $this->tenants()->get();
            if ($stores->count() < 2) {
                $stores->each(fn (Tenant $last) => $last->subscriptions()->update(['discount_percent' => 0]));
                $this->delete();
            } elseif (! $stores->contains('id', $this->primary_tenant_id)) {
                $this->makePrimary($stores->first());
            }
        });
    }

    /**
     * The primary store pays the full price, and the one it takes over from, if
     * that is still there, gets the discount for extra stores. The others keep
     * theirs. The organization is called after its primary store.
     */
    private function makePrimary(Tenant $store): void
    {
        DB::transaction(function () use ($store) {
            $former = Tenant::find($this->primary_tenant_id);
            $this->update(['primary_tenant_id' => $store->id, 'name' => $store->name]);
            $store->subscriptions()->update(['discount_percent' => 0]);
            $former?->subscriptions()->update(['discount_percent' => PlatformSetting::extraStoreDiscount()]);
        });
        ActivityLog::log('organization.primary_changed', "\"{$store->name}\" is now the first store of its owner and pays the full price", $store, null, $store->id);
    }
}
