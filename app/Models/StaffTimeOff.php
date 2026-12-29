<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** Whole days on which someone takes no appointments. */
class StaffTimeOff extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $table = 'staff_time_off';

    protected $fillable = ['tenant_id', 'client_user_id', 'from_date', 'to_date'];

    protected $casts = ['from_date' => 'date:Y-m-d', 'to_date' => 'date:Y-m-d'];
}
