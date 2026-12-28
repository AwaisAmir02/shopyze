<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Unpublished page builder work on the homepage or one CMS page. blocks is an
 * ordered list of
 *
 *   {uid, id, type, title, subtitle, is_enabled, config, style}
 *
 * where id is the live storefront_sections row the block came from (null for
 * a new one) and uid identifies the block within the draft. Read and changed
 * through App\Services\Builder\DraftManager.
 */
class BuilderDraft extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'context', 'blocks', 'revision', 'base_hash',
        'previous_blocks', 'last_published_at', 'updated_by',
    ];

    protected $casts = [
        'blocks' => 'array',
        'revision' => 'integer',
        'previous_blocks' => 'array',
        'last_published_at' => 'datetime',
    ];

    /** One block by uid, or null. */
    public function block(string $uid): ?array
    {
        return collect($this->blocks)->firstWhere('uid', $uid);
    }
}
