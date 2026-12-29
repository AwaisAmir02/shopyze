<?php

namespace App\Models;

use App\Services\Customers\CustomerFilters;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A named group of customers. Who is in it is looked up each time, so it stays up to date. */
class CustomerSegment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'name', 'filters'];

    protected $casts = ['filters' => 'array'];

    public function filters(): CustomerFilters
    {
        return CustomerFilters::from($this->filters ?? []);
    }

    public function customers(): Builder
    {
        return $this->filters()->customers();
    }
}
