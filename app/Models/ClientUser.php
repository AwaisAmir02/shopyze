<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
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
