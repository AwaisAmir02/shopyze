<?php

namespace Tests\Feature\Payments;

use App\Models\PaymentEvent;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentStatus;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_fake_gateway_marks_its_own_payments_as_paid(): void
    {
        $gateway = app(PaymentGateway::class);
        $this->assertInstanceOf(FakeGateway::class, $gateway);

        $checkout = $gateway->checkout('2500.00', 'PKR', 'Bold theme', 'http://acme.localhost/back');
        $this->assertSame('http://acme.localhost/back', $checkout->url);
        $this->assertSame(PaymentStatus::Paid, app(PaymentGateway::class)->status($checkout->reference)->status);
        $this->assertSame(PaymentStatus::Pending, $gateway->status('fake_unknown')->status);
    }

    public function test_the_fake_gateway_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('cannot be used in production');
        app(PaymentGateway::class);
    }

    public function test_an_unknown_gateway_is_an_error(): void
    {
        config(['payments.gateway' => 'nope']);
        $this->expectExceptionMessage('Unknown payment gateway "nope"');
        app(PaymentGateway::class);
    }

    public function test_a_gateway_event_is_stored_once(): void
    {
        $event = ['gateway' => 'fake', 'event_id' => 'evt_1', 'type' => 'payment.succeeded', 'payload' => ['a' => 1]];
        PaymentEvent::create($event);
        $this->expectException(UniqueConstraintViolationException::class);
        PaymentEvent::create($event);
    }
}
