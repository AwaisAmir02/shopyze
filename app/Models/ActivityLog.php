<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'causer_id',
        'causer_type',
        'action',
        'subject_type',
        'subject_id',
        'description',
    ];

    public function causer(): MorphTo
    {
        return $this->morphTo();
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** $tenantId: whose log it belongs to, when no store is bound (the central host). */
    public static function log(string $action, ?string $description = null, ?Model $subject = null, ?Model $causer = null, ?int $tenantId = null): self
    {
        // auth()->user() only resolves the default 'web' guard, which no
        // real user (Admin/ClientUser/Customer) authenticates against -
        // check every real guard explicitly instead.
        $causer = $causer
            ?? auth('admin')->user()
            ?? auth('client')->user()
            ?? auth('customer')->user();

        return self::create([
            'tenant_id' => $tenantId,
            'causer_id' => $causer ? $causer->getKey() : null,
            'causer_type' => $causer ? get_class($causer) : null,
            'action' => $action,
            'subject_id' => $subject ? $subject->getKey() : null,
            'subject_type' => $subject ? get_class($subject) : null,
            'description' => $description,
        ]);
    }
}
