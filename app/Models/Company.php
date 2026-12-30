<?php

namespace App\Models;

use App\Support\StoreTime;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** A business the store sells to: its customers see its prices once signed in, and can pay by invoice. */
class Company extends Model
{
    use BelongsToTenant;

    /** Days to pay an invoice => how the store calls it. */
    public const TERMS = [0 => 'No terms: they pay like everybody else', 7 => 'Net 7', 15 => 'Net 15', 30 => 'Net 30', 45 => 'Net 45', 60 => 'Net 60', 90 => 'Net 90'];

    protected $fillable = ['tenant_id', 'name', 'payment_terms', 'note'];

    protected $casts = ['payment_terms' => 'integer'];

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(CompanyPrice::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function paysByInvoice(): bool
    {
        return $this->payment_terms > 0;
    }

    /** When an order of today has to be paid. */
    public function dueOn(): Carbon
    {
        return StoreTime::today()->addDays($this->payment_terms);
    }

    public function terms(): string
    {
        return $this->paysByInvoice() ? (self::TERMS[$this->payment_terms] ?? "Net {$this->payment_terms}") : 'No terms';
    }
}
