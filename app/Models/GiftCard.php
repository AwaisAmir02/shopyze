<?php

namespace App\Models;

use App\Support\Currency;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Credit given away as a code. It pays for a whole order: goods, delivery and tax. */
class GiftCard extends Model
{
    use BelongsToTenant;

    /** Without 0, O, 1, I and L, which are easily mixed up. */
    private const LETTERS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    public const CODE_PATTERN = '/^[A-Z0-9][A-Z0-9-]*[A-Z0-9]$/';

    protected $fillable = ['tenant_id', 'code', 'currency_code', 'initial_balance', 'remaining_balance', 'is_active', 'expires_at', 'note'];

    protected $casts = [
        'initial_balance' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
        'is_active' => 'boolean',
        'expires_at' => 'date',
    ];

    public static function newCode(): string
    {
        do {
            $code = implode('-', array_map(fn () => implode('', array_map(fn () => self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)], range(1, 4))), range(1, 4)));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    /** As it is stored, from what someone typed. */
    public static function cleanCode(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function hasExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lt(today());
    }

    /** Why it can't pay for anything, in the shopper's words; null when it can. */
    public function problem(): ?string
    {
        return match (true) {
            ! $this->is_active => __('This gift card is not active.'),
            $this->hasExpired() => __('This gift card expired on :date.', ['date' => $this->expires_at->translatedFormat('M d, Y')]),
            $this->remaining_balance <= 0 => __('This gift card has no credit left.'),
            $this->currency_code !== Currency::current() => __('This gift card is in another currency, so it cannot be used here.'),
            default => null,
        };
    }

    /** The end of the code, to name a card without giving it away. */
    public function ending(): string
    {
        return '…' . substr($this->code, -4);
    }

    public function money(float|int|string $amount): string
    {
        return Currency::format($amount, $this->currency_code);
    }
}
