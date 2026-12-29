<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** When someone takes appointments on one day of the week, on the store's clock. */
class StaffHours extends Model
{
    use BelongsToTenant;

    public const WEEKDAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    public $timestamps = false;

    protected $table = 'staff_hours';

    protected $fillable = ['tenant_id', 'client_user_id', 'weekday', 'starts_at', 'ends_at'];

    protected $casts = ['weekday' => 'integer'];
}
