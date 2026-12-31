<?php

namespace App\Mail\Orders;

use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/** Tells the store itself that it has an order. The shopper gets OrderPlaced. */
class NewOrder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public Tenant $tenant)
    {
    }

    /** To the store's contact address, or else to its owner. */
    public static function tell(Order $order, Tenant $tenant): void
    {
        if ($to = $tenant->contact_email ?: $tenant->owner_email) {
            Mail::to($to)->send(new self($order, $tenant));
        }
    }

    public function envelope(): Envelope
    {
        // Not from the contact address like the shopper's emails: that is who gets this one.
        return new Envelope(
            from: new Address(config('mail.from.address'), $this->tenant->name),
            subject: "New order {$this->order->order_number}: {$this->order->money($this->order->total)}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.orders.new-order');
    }
}
