<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An event a payment gateway sent us, stored once per event_id. */
class PaymentEvent extends Model
{
    protected $fillable = ['gateway', 'event_id', 'type', 'payload', 'processed_at'];

    protected $casts = [
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];
}
