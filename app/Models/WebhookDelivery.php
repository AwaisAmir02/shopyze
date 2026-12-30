<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** One event the Custom Webhook plugin sent, or tries to send, to the store's own address (SendWebhook). */
class WebhookDelivery extends Model
{
    use BelongsToTenant, MassPrunable;

    public const KEPT_DAYS = 30;

    protected $fillable = ['tenant_id', 'event', 'about', 'attempts', 'status_code', 'error', 'delivered_at', 'failed_at'];

    protected $casts = ['delivered_at' => 'datetime', 'failed_at' => 'datetime'];

    /** Every day, see routes/console.php. */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::KEPT_DAYS));
    }
}
