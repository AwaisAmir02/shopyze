<?php

namespace App\Services\Payments;

use Illuminate\Contracts\Container\Container;
use RuntimeException;

/** The gateways of config/payments.php. A payment stays with the one it was started at. */
class PaymentGateways
{
    public function __construct(private Container $container)
    {
    }

    /** The gateway new payments go to. */
    public function current(): PaymentGateway
    {
        return $this->get((string) config('payments.gateway'));
    }

    public function get(string $name): PaymentGateway
    {
        return $this->container->make($this->class($name) ?? throw new RuntimeException("Unknown payment gateway \"{$name}\"."));
    }

    /** Whether webhook calls for this gateway are answered here; never for the fake one in production. */
    public function accepts(string $name): bool
    {
        $class = $this->class($name);

        return $class !== null && ! ($class === FakeGateway::class && app()->isProduction());
    }

    private function class(string $name): ?string
    {
        return config('payments.gateways')[$name] ?? null;
    }
}
