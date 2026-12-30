<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A place where goods are kept. Every store has one default location, and orders take their goods from there. */
class Location extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'name', 'address', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public static function defaultOf(int $tenantId): self
    {
        return self::withoutGlobalScopes()->firstOrCreate(['tenant_id' => $tenantId, 'is_default' => true], ['name' => 'Main location']);
    }
}
