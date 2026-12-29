<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A setting of the platform itself (not of one store), changed by the super admin. */
class PlatformSetting extends Model
{
    public const TRIAL_DAYS = 'trial_days';

    protected $primaryKey = 'key';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /** How long a store that signs up can be used before paying. */
    public static function trialDays(): int
    {
        return max(1, (int) static::findOrFail(self::TRIAL_DAYS)->value);
    }
}
