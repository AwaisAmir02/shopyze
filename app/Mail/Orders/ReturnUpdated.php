<?php

namespace App\Mail\Orders;

use App\Models\OrderReturn;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The store approved, rejected or refunded a return. */
class ReturnUpdated extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** As it was when this was sent: the return may have moved on before the queue gets to it. Null in a mail queued before this was kept. */
    public ?string $status = null;

    public function __construct(public OrderReturn $return, public Tenant $tenant)
    {
        $this->status = $return->status;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->tenant->contact_email ?: config('mail.from.address'), $this->tenant->name),
            subject: "Your return for order {$this->return->order->order_number} was " . ($this->status ?? $this->return->status),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.orders.return-updated');
    }
}
