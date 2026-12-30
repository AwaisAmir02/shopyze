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
     * @param int|null $locationId where the goods are; null for the default location
     * @return list<array{label: string, available: int, wanted: int}> the lines that ask for more than there is
     */
    public static function lockStock(array $cart, ?int $locationId = null): array
    {
        $short = [];
        foreach (self::goods($cart) as $good) {
            $available = max(0, (int) self::stockRow($good, $locationId)?->qty);
            if ($available < $good['qty']) {
                $short[] = ['label' => $good['label'], 'available' => $available, 'wanted' => $good['qty']];
            }
        }

        return $short;
    }

    /** @param array $order the order's own fields; it gets its number here */
    public static function write(array $order, array $cart): Order
    {
        $order = Order::create($order + ['location_id' => Location::defaultOf(app('tenant')->id)->id, 'order_number' => 'ORD-' . strtoupper(Str::random(8)), 'status' => 'pending', 'payment_status' => 'pending']);
        foreach ($cart as $line) {
            $order->items()->create(['product_id' => $line['product_id'], 'variant_id' => $line['variant_id'], 'qty' => $line['qty'], 'price' => $line['price'], 'components' => self::components($line)]);
        }
        self::takeOut($cart, $order->location_id);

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

    /** Takes the goods of these lines out of stock, at the location of the order or else the default one. */
    public static function takeOut(array $lines, ?int $locationId = null): void
    {
        foreach (self::goods($lines) as $good) {
            self::stockRow($good, $locationId)?->decrement('qty', $good['qty']);
        }
    }

    public static function putBack(array $lines, ?int $locationId = null): void
    {
        foreach (self::goods($lines) as $good) {
            self::stockRow($good, $locationId)?->increment('qty', $good['qty']);
        }
    }

    /** What is in a bundle now, as an order remembers it; null for any other product. */
    private static function components(array $line): ?array
    {
        $product = Product::find($line['product_id']);

        return $product?->isBundle()
            ? $product->bundleItems()->with('product', 'variant')->get()->map(fn ($item) => $item->only('product_id', 'variant_id', 'qty') + ['name' => $item->label()])->all()
            : null;
    }

    /**
     * What the lines take from the shelves: every good once, a bundle as the
     * products in it, nothing for a service. In the one order in which stock
     * is locked, so that two orders of the same goods don't wait for each other.
     *
     * @param array $lines of a bag, or of an order with the "components" it remembers
     * @return list<array{product_id: ?int, variant_id: ?int, qty: int, label: string}>
     */
    private static function goods(array $lines): array
    {
        $services = Product::whereIn('id', array_column($lines, 'product_id'))->where('product_type', Product::SERVICE)->pluck('id')->all();
        $goods = [];
        foreach ($lines as $line) {
            if (in_array((int) $line['product_id'], $services, true)) {
                continue;
            }
            $name = ($line['name'] ?? '') . (! empty($line['variant_name']) ? " ({$line['variant_name']})" : '');
            $parts = array_key_exists('components', $line) ? $line['components'] : self::components($line);
            foreach ($parts === null ? [$line] : $parts as $part) {
                $key = (int) $part['product_id'] . '_' . (int) $part['variant_id'];
                $goods[$key] ??= ['product_id' => $part['product_id'], 'variant_id' => $part['variant_id'], 'qty' => 0, 'label' => $parts === null ? $name : "{$part['name']} (in {$name})"];
                $goods[$key]['qty'] += $part['qty'] * ($parts === null ? 1 : $line['qty']);
            }
        }
        usort($goods, fn ($a, $b) => [(int) $a['product_id'], (int) $a['variant_id']] <=> [(int) $b['product_id'], (int) $b['variant_id']]);

        return $goods;
    }

    /** The number of a line's product or variant at the location, held until the transaction ends; null when it is gone. */
    private static function stockRow(array $line, ?int $locationId): ?StockLevel
    {
        $product = Product::find($line['product_id']);
        if (! $product || ($line['variant_id'] && ! ProductVariant::where('product_id', $product->id)->whereKey($line['variant_id'])->exists())) {
            return null;
        }

        return Stock::hold($locationId ?? Location::defaultOf($product->tenant_id)->id, $product->id, $line['variant_id'] ? (int) $line['variant_id'] : null);
    }
}
