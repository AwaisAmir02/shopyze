<?php

namespace App\Plugins;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;

/** Something that happened in a store, whoever did it, as told to its plugins (Plugin::storeEvent()). */
final class StoreEvent
{
    public const ORDER_PLACED = 'order.placed';
    public const ORDER_STATUS_CHANGED = 'order.status_changed';
    public const CUSTOMER_CREATED = 'customer.created';

    /** Event => how the dashboard calls it. */
    public const NAMES = [
        self::ORDER_PLACED => 'An order was placed',
        self::ORDER_STATUS_CHANGED => 'The status of an order changed',
        self::CUSTOMER_CREATED => 'A customer was added',
    ];

    /** @param string|null $previousStatus for ORDER_STATUS_CHANGED */
    public function __construct(
        public readonly string $name,
        public readonly Tenant $store,
        public readonly Order|Customer $subject,
        public readonly ?string $previousStatus = null,
    ) {
    }
}
