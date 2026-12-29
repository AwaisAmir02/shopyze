<?php

namespace App\Mail\Bookings;

use App\Models\Order;
use App\Models\Tenant;
use App\Support\StoreTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingConfirmed extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public Tenant $tenant)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->tenant->contact_email ?: config('mail.from.address'), $this->tenant->name),
            subject: 'Booked: ' . $this->order->booking->product->name . ', ' . StoreTime::format($this->order->booking->starts_at, $this->tenant),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.bookings.confirmed');
    }
}
