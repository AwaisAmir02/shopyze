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

class OrderStatusChanged extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** As it was when this was sent: the order may have moved on before the queue gets to it. Null in a mail queued before this was kept. */
    public ?string $status = null;

    public function __construct(
        public Order $order,
        public Tenant $tenant,
        public string $previousStatus,
    ) {
        $this->status = $order->status;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->tenant->contact_email ?: config('mail.from.address'), $this->tenant->name),
            subject: "Order {$this->order->order_number} is now " . ($this->status ?? $this->order->status),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.status-changed',
        );
    }
}
