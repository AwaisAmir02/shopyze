<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A setting of the platform itself (not of one store), changed by the super admin. */
class PlatformSetting extends Model
{
    public const TRIAL_DAYS = 'trial_days';
    public const EXTRA_STORE_DISCOUNT = 'extra_store_discount';

    protected $primaryKey = 'key';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /** How long a store that signs up can be used before paying. */
    public static function trialDays(): int
    {
        return max(1, (int) static::findOrFail(self::TRIAL_DAYS)->value);
    }

    /** How many percent a new store of an organization pays less than its plan's price. */
    public static function extraStoreDiscount(): int
    {
        return min(100, max(0, (int) static::findOrFail(self::EXTRA_STORE_DISCOUNT)->value));
    }
}
