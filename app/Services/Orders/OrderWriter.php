<?php

namespace App\Services\Orders;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Services\Inventory\Stock;
use Illuminate\Support\Str;

/**
 * Turns a bag (App\Services\Checkout\Bag) into an order and takes the goods
 * out of stock: for checkout and for the orders the store makes itself. Call
 * both methods inside one transaction, lockStock() first.
 */
final class OrderWriter
{
    /**
     * Holds the stock of every line, so that nobody else can sell it until the
     * transaction ends.
     *
     * @return list<array{label: string, available: int, wanted: int}> the lines that ask for more than there is
     */
    public static function lockStock(array $cart): array
    {
        $short = [];
        foreach ($cart as $line) {
            if (self::isService($line)) {
                continue;
            }
            $available = max(0, (int) self::stockRow($line)?->qty);
            if ($available < (int) $line['qty']) {
                $short[] = [
                    'label' => $line['name'] . (! empty($line['variant_name']) ? " ({$line['variant_name']})" : ''),
                    'available' => $available,
                    'wanted' => (int) $line['qty'],
                ];
            }
        }

        return $short;
    }

    /** @param array $order the order's own fields; it gets its number here */
    public static function write(array $order, array $cart): Order
    {
        $order = Order::create($order + ['order_number' => 'ORD-' . strtoupper(Str::random(8)), 'status' => 'pending', 'payment_status' => 'pending']);
        foreach ($cart as $line) {
            $order->items()->create(['product_id' => $line['product_id'], 'variant_id' => $line['variant_id'], 'qty' => $line['qty'], 'price' => $line['price']]);
            self::moveStock($line, -$line['qty']);
        }

        return $order;
    }

    /** The delivery address as orders keep it (Order::phone() and addressParts() read it back). */
    public static function address(string $name, ?string $address, string $country, ?string $phone): string
    {
        return implode("\n", array_filter([$name, $address, strtoupper($country), $phone ? "Phone: {$phone}" : null]));
    }

    /** The store's customer with this email; a new one gets a password nobody knows, and can ask for another. */
    public static function customer(string $email, string $name, ?string $phone = null): Customer
    {
        return Customer::firstOrCreate(['email' => strtolower($email)], ['name' => $name, 'phone' => $phone, 'password' => Str::random(40)]);
    }

    /** Takes goods out of stock (less than 0) or puts them back. */
    public static function moveStock(array $line, int $by): void
    {
        if (! self::isService($line)) {
            self::stockRow($line)?->increment('qty', $by);
        }
    }

    /** Services have no stock. */
    private static function isService(array $line): bool
    {
        return Product::whereKey($line['product_id'])->where('product_type', Product::SERVICE)->exists();
    }

    /** The number of a line's product or variant at the default location, held until the transaction ends; null when it is gone. */
    private static function stockRow(array $line): ?StockLevel
    {
        $product = Product::find($line['product_id']);
        if (! $product || ($line['variant_id'] && ! ProductVariant::where('product_id', $product->id)->whereKey($line['variant_id'])->exists())) {
            return null;
        }

        return Stock::hold(Location::defaultOf($product->tenant_id)->id, $product->id, $line['variant_id'] ? (int) $line['variant_id'] : null);
    }
}
