<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** One store's use of one plugin. Read and written through App\Plugins\StorePlugins. */
class TenantPlugin extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'plugin_key', 'is_enabled', 'settings'];

    protected $casts = [
        'is_enabled' => 'boolean',
        'settings' => 'array',
    ];
}
