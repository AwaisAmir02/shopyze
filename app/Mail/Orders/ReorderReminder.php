<?php

namespace App\Mail\Orders;

use App\Models\ProductSubscription;
use App\Models\Tenant;
use App\Support\TenantUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** "Time to order it again", for a subscription product. */
class ReorderReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** The customer or the product was deleted while the email waited. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Tenant $tenant, public ProductSubscription $subscription)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->tenant->contact_email ?: config('mail.from.address'), $this->tenant->name),
            subject: "Time to order {$this->subscription->product->name} again?",
        );
    }

    public function content(): Content
    {
        $link = fn (string $route) => TenantUrl::forTenant($this->tenant, route($route, $this->subscription->token, false));

        return new Content(view: 'emails.orders.reorder-reminder', with: ['orderUrl' => $link('storefront.reorder'), 'stopUrl' => $link('storefront.subscription.stop')]);
    }
}
