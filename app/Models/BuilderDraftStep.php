<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One step of a draft's undo or redo history. Written and read by App\Services\Builder\DraftHistory. */
class BuilderDraftStep extends Model
{
    protected $fillable = ['is_redo', 'merge_key', 'blocks'];

    protected $casts = ['is_redo' => 'boolean', 'blocks' => 'array'];
}
