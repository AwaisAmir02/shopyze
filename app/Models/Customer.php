<?php

namespace App\Models;

use App\Support\Search;
use App\Support\TenantUrl;
use App\Traits\BelongsToTenant;
use App\Traits\HasTags;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;
use App\Notifications\ResetPasswordLink;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Authenticatable
{
    use Notifiable, BelongsToTenant, HasTags;

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'phone',
        'note',
        'tags',
    ];

    /** Notes and tags are the store's own words about the shopper. */
    protected $hidden = [
        'note',
        'tags',
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'unsubscribed_at' => 'datetime',
    ];

    /** By name, email or phone number; checkout writes the phone number into the order's address. */
    public function scopeSearch($query, string $text): void
    {
        $like = Search::contains($text);
        $query->where(fn ($q) => Search::orPhone($q->whereAny(['name', 'email', 'phone'], 'like', $like)
            ->orWhereHas('orders', fn ($q) => Search::orPhone($q->where('shipping_address', 'like', '%Phone: ' . substr($like, 1)), 'shipping_address', $text)), 'phone', $text));
    }

    /** Who they buy for. */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** The link in marketing emails. Signed without the host: they are made in the queue, where route() doesn't know the store's. */
    public function unsubscribeUrl(Tenant $store): string
    {
        return TenantUrl::forTenant($store, URL::signedRoute('storefront.unsubscribe', ['customer' => $this->id], absolute: false));
    }

    public function latestOrder(): HasOne
    {
        return $this->hasOne(Order::class)->latestOfMany();
    }

    /** The number on the account, else the one given with the last order. */
    public function contactPhone(): ?string
    {
        return $this->phone ?: $this->latestOrder?->phone();
    }

    /**
     * Customer emails are unique per store, not globally, so reset tokens are
     * keyed by tenant + email: a link issued by one store can never reset a
     * same-email account at another store.
     */
    public function getEmailForPasswordReset(): string
    {
        return $this->tenant_id . '|' . strtolower($this->email);
    }

    /**
     * Built during the tenant request, so route() targets the store's own host.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordLink(
            route('storefront.password.reset', ['token' => $token, 'email' => $this->email]),
            $this->tenant?->name ?? 'store'
        ));
    }
}
