<?php

namespace App\Mail\Orders;

use App\Models\Order;
use App\Models\Tenant;
use App\Support\TenantUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/** "How do you like it?", some days after an order was completed (reviews:ask). */
class ReviewRequest extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** The order or its customer was deleted while the email waited. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Tenant $tenant, public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->tenant->contact_email ?: config('mail.from.address'), $this->tenant->name),
            subject: "How do you like your order from {$this->tenant->name}?",
        );
    }

    /** Lets mail programs show their own unsubscribe button. */
    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<' . $this->order->customer->unsubscribeUrl($this->tenant) . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.orders.review-request', with: [
            // Signed without the host: route() doesn't know the store's in the queue.
            'url' => TenantUrl::forTenant($this->tenant, URL::signedRoute('storefront.review', ['order' => $this->order->id], absolute: false)),
            'unsubscribeUrl' => $this->order->customer->unsubscribeUrl($this->tenant),
            'items' => $this->order->toReview()->pluck('name'),
        ]);
    }
}
