<?php

namespace App\Models;

use App\Services\Customers\CustomerFilters;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One email to all customers of a store or to a segment of them. */
class MarketingCampaign extends Model
{
    use BelongsToTenant;

    /** All stores send through the same mail server, so none may flood it. */
    public const MAX_PER_DAY = 3;

    protected $fillable = ['tenant_id', 'subject', 'body', 'customer_segment_id', 'audience', 'filters', 'sent_at', 'last_customer_id', 'sent_count', 'finished_at'];

    protected $casts = ['filters' => 'array', 'sent_at' => 'datetime', 'finished_at' => 'datetime'];

    public function segment(): BelongsTo
    {
        return $this->belongsTo(CustomerSegment::class, 'customer_segment_id');
    }

    public function isSent(): bool
    {
        return $this->sent_at !== null;
    }

    /** Its segment was deleted: the owner has to choose again. */
    public function lostSegment(): bool
    {
        return ! $this->isSent() && $this->customer_segment_id !== null && $this->segment === null;
    }

    public function audienceName(): string
    {
        return $this->audience ?? ($this->customer_segment_id === null ? 'All customers' : ($this->segment?->name ?? 'A deleted segment'));
    }

    /** Who gets it: never those who unsubscribed. */
    public function recipients(): Builder
    {
        $filters = $this->isSent() ? CustomerFilters::from($this->filters ?? []) : ($this->segment?->filters() ?? CustomerFilters::from([]));

        return $filters->customers()->whereNull('unsubscribed_at')->when($this->lostSegment(), fn ($q) => $q->whereRaw('1 = 0'));
    }
}
