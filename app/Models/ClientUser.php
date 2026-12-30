<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;
use App\Notifications\ResetPasswordLink;
use Spatie\Permission\Traits\HasRoles;

class ClientUser extends Authenticatable
{
    use Notifiable, BelongsToTenant, HasRoles;

    /** How long an invitation link works. */
    public const INVITE_DAYS = 7;

    /** The parts of the admin that the owner opens to each member of staff. */
    public const AREAS = [
        'analytics' => ['Sales figures', 'The numbers on the dashboard, and Analytics'],
        'products' => ['Products', 'Products and categories'],
        'orders' => ['Orders', 'Orders and appointments, their status and payment'],
        'customers' => ['Customers', 'Customers, their tags, notes and segments, and companies'],
        'coupons' => ['Discounts', 'Coupon codes and gift cards'],
        'campaigns' => ['Campaigns', 'Emails to all customers or a segment, and automations'],
        'posts' => ['Blog', 'Blog posts'],
        'media' => ['Media library', 'All images of the store'],
        'settings' => ['Settings', 'Shipping and tax'],
        'support' => ['Support', 'Support tickets with us'],
    ];

    protected $guard_name = 'client'; // Spatie guard name

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'invited_at' => 'datetime',
        'areas' => 'array',
    ];

    protected static function booted(): void
    {
        // Whoever sets a password (invitation or "forgot password") has joined.
        static::updating(function (self $user) {
            if ($user->isDirty('password')) {
                $user->invited_at = null;
            }
        });
    }

    /** When they take appointments. */
    public function hours(): HasMany
    {
        return $this->hasMany(StaffHours::class);
    }

    public function timeOff(): HasMany
    {
        return $this->hasMany(StaffTimeOff::class);
    }

    public function isOwner(): bool
    {
        return $this->hasRole('Owner');
    }

    /** Whether they may open at least one of these areas. The owner may open everything. */
    public function mayUse(string ...$areas): bool
    {
        return $this->isOwner() || $this->areas === null || array_intersect($areas, $this->areas) !== [];
    }

    /**
     * The link where an invited member of staff chooses a password. It is
     * signed without the host, so it also works behind a proxy; the key ends
     * it once a password is set or a newer invitation is sent.
     */
    public function invitationUrl(): string
    {
        return url(URL::temporarySignedRoute('client.invitation.show', $this->invited_at->addDays(self::INVITE_DAYS),
            ['user' => $this->id, 'key' => $this->invitationKey()], absolute: false));
    }

    public function invitationKey(): string
    {
        return hash_hmac('sha256', implode('|', [$this->id, $this->password, $this->invited_at?->timestamp]), config('app.key'));
    }

    /**
     * Built during the tenant request, so route() targets the store's own host.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordLink(
            route('client.password.reset', ['token' => $token, 'email' => $this->email]),
            ($this->tenant?->name ?? 'Store') . ' admin'
        ));
    }
}
