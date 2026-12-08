<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One image in a store's media library (see App\Services\Media\MediaLibrary). */
class MediaAsset extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'path', 'url', 'original_name', 'mime_type', 'size',
        'width', 'height', 'uploaded_by', 'uploaded_by_name',
    ];

    protected $casts = [
        'size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        return $this->size >= 1048576
            ? number_format($this->size / 1048576, 1) . ' MB'
            : max(1, (int) round($this->size / 1024)) . ' KB';
    }

    /** Shape returned to the picker / library JSON. */
    public function toPickerArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'name' => $this->original_name,
            'mime' => $this->mime_type,
            'size' => $this->humanSize(),
            'width' => $this->width,
            'height' => $this->height,
            'uploaded_by' => $this->uploaded_by_name,
            'uploaded_at' => $this->created_at?->toDayDateTimeString(),
        ];
    }
}
