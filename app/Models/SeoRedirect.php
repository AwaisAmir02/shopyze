<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** SEO Tools: an old address and where it leads now. Written through App\Plugins\SeoTools\Redirects. */
class SeoRedirect extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'from_path', 'to_url', 'is_automatic', 'hits', 'last_used_at'];

    protected $casts = ['is_automatic' => 'boolean', 'last_used_at' => 'datetime'];
}
