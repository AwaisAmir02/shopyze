<?php

namespace App\Mail\Orders;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** "You left something in your bag", sent when the store asks for it. */
class CheckoutReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param list<array{name: string, qty: int, price: string}> $lines
     * @param string $url back to the bag; made in the store's request, so it has the store's own host
     */
    public function __construct(public Tenant $tenant, public array $lines, public string $url)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->tenant->contact_email ?: config('mail.from.address'), $this->tenant->name),
            subject: "Your bag at {$this->tenant->name} is waiting",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.orders.checkout-reminder');
    }
}
