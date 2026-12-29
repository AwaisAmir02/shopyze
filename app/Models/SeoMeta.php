<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** SEO Tools: what the owner chose for one page. Used through App\Plugins\SeoTools\SearchAppearance. */
class SeoMeta extends Model
{
    use BelongsToTenant;

    protected $table = 'seo_meta';

    protected $fillable = ['tenant_id', 'subject_type', 'subject_id', 'title', 'description', 'image', 'noindex'];

    protected $casts = ['noindex' => 'boolean'];
}
