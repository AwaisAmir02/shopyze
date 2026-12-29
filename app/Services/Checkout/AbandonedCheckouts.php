<?php

namespace App\Services\Checkout;

use App\Models\AbandonedCheckout;
use App\Models\Order;
use App\Support\Currency;
use Illuminate\Support\Str;

/**
 * Keeps the bag of a shopper who has given an email at checkout, so that the
 * store can remind them of it. It is written while they shop, not collected
 * from the sessions afterwards: those can be encrypted, in another store or
 * already gone. The row is found again by a token in the shopper's session.
 */
final class AbandonedCheckouts
{
    private const TOKEN = 'checkout_token';
    public const EMAIL = 'checkout_email';

    /** Call when the shopper gives an email at checkout, or opens it signed in. */
    public function remember(string $email): void
    {
        session()->put(self::EMAIL, $email = strtolower(trim($email)));
        if (! $cart = session('cart', [])) {
            return;
        }

        $row = $this->current() ?? new AbandonedCheckout(['token' => Str::random(48)]);
        $row->fill(['email' => $email])->fill($this->snapshot($cart))->save();
        session()->put(self::TOKEN, $row->token);

        // The same person on another device or an earlier day: the newest bag is the one that counts.
        AbandonedCheckout::where('email', $email)->whereKeyNot($row->id)->where('reminders', 0)->delete();
    }

    /** Call when the bag changes: the row follows, and an emptied bag was not abandoned. */
    public function bagChanged(): void
    {
        if (! $row = $this->current()) {
            return;
        }
        $cart = session('cart', []);
        $cart ? $row->update($this->snapshot($cart)) : $row->delete();
    }

    /** Call when an order was placed: what led to it is no longer abandoned. */
    public function ordered(Order $order, string $email): void
    {
        $mine = fn () => AbandonedCheckout::whereNull('recovered_at')
            ->where(fn ($q) => $q->where('email', strtolower($email))->orWhere('token', (string) session(self::TOKEN)));
        $mine()->where('reminders', 0)->delete();
        // One order is one bag brought back, however often they were reminded.
        $mine()->latest('reminded_at')->first()?->update(['order_id' => $order->id, 'recovered_at' => now()]);
        $mine()->delete();
        session()->forget([self::TOKEN, self::EMAIL]);
    }

    /** Puts the bag back into this browser. False when nothing of it can be bought any more. */
    public function resume(AbandonedCheckout $row): bool
    {
        $bag = Bag::refreshed($row->cart);
        if (! $bag) {
            return false;
        }
        session()->put('cart', $bag + session('cart', []));
        session()->put([self::TOKEN => $row->token, self::EMAIL => $row->email]);

        return true;
    }

    private function current(): ?AbandonedCheckout
    {
        $token = session(self::TOKEN);

        return $token ? AbandonedCheckout::where('token', $token)->whereNull('recovered_at')->first() : null;
    }

    private function snapshot(array $cart): array
    {
        return ['cart' => $cart, 'value' => Bag::value($cart), 'currency_code' => Currency::current(), 'last_active_at' => now()];
    }
}
