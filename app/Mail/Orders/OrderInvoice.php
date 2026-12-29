<?php

namespace App\Mail\Orders;

use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;

/** An order the store wrote for the customer, with what there is to pay. */
class OrderInvoice extends OrderPlaced
{
    public bool $invoice = true;

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->tenant->contact_email ?: config('mail.from.address'), $this->tenant->name),
            subject: "Invoice for order {$this->order->order_number}",
        );
    }
}
