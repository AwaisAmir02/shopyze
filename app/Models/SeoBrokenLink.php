<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** SEO Tools: an address visitors asked for that leads nowhere. Written through App\Plugins\SeoTools\BrokenLinks. */
class SeoBrokenLink extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'path', 'hits', 'last_seen_at'];

    protected $casts = ['last_seen_at' => 'datetime'];
}
