<?php

namespace App\Services\Orders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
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
            $row = self::stockRow($line, lock: true);
            if (! self::isCounted($row)) {
                continue;
            }
            $available = max(0, (int) $row?->stock_qty);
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
        $row = self::stockRow($line, lock: true);
        if ($row && self::isCounted($row)) {
            $row->increment('stock_qty', $by);
        }
    }

    /** Services have no stock. */
    private static function isCounted(Product|ProductVariant|null $row): bool
    {
        return ! ($row instanceof Product && $row->isService());
    }

    /** Where the stock of a line is counted. */
    private static function stockRow(array $line, bool $lock = false): Product|ProductVariant|null
    {
        $query = $line['variant_id']
            ? ProductVariant::where('product_id', $line['product_id'])->whereKey($line['variant_id'])
            : Product::whereKey($line['product_id']);

        return $query->when($lock, fn ($q) => $q->lockForUpdate())->first();
    }
}
