<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\ResetPasswordLink;
use Spatie\Permission\Traits\HasRoles;

class ClientUser extends Authenticatable
{
    use Notifiable, BelongsToTenant, HasRoles;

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
    ];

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
