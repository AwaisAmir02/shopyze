<?php

namespace App\Mail\Marketing;

use App\Models\Automation;
use App\Models\Customer;
use App\Models\MarketingCampaign;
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

/** What a store writes to its customers itself: a campaign, or the email of an automation. */
class CampaignEmail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** What the store writes where the customer's name goes. */
    public const NAME = '{name}';

    /** And the number of the order an automation is about. */
    public const ORDER = '{order}';

    /** The campaign or the customer was deleted while the email waited. */
    public bool $deleteWhenMissingModels = true;

    /** @param Customer|null $customer null for the preview and the test email */
    public function __construct(public MarketingCampaign|Automation $campaign, public Tenant $tenant, public ?Customer $customer = null, public ?Order $order = null)
    {
    }

    public function send($mailer)
    {
        return $this->isWanted() ? parent::send($mailer) : null;
    }

    /** While the email waits in the queue someone may unsubscribe, the order go on or the automation be turned off. */
    public function isWanted(): bool
    {
        if (! $this->customer) {
            return true;
        }
        $fits = ! $this->campaign instanceof Automation || ($this->campaign->isOn() && (! $this->order || $this->order->status === $this->campaign->order_status));

        return $fits && ! $this->customer->unsubscribed_at;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->tenant->contact_email ?: config('mail.from.address'), $this->tenant->name),
            subject: $this->withName($this->campaign->subject),
        );
    }

    /** Lets mail programs show their own unsubscribe button. */
    public function headers(): Headers
    {
        return new Headers(text: $this->customer ? [
            'List-Unsubscribe' => '<' . $this->unsubscribeUrl() . '>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ] : []);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.marketing.campaign', with: ['body' => $this->bodyHtml(), 'unsubscribeUrl' => $this->unsubscribeUrl()]);
    }

    /** The body, sanitized when it was saved, with addresses that work outside the store. */
    private function bodyHtml(): string
    {
        $store = rtrim(TenantUrl::forTenant($this->tenant), '/');
        $html = preg_replace('#\b(src|href)="/(?!/)#', '$1="' . $store . '/', $this->withName($this->campaign->body, e(...)));

        return str_replace('<img ', '<img style="max-width:100%; height:auto;" ', $html);
    }

    private function withName(string $text, ?\Closure $escape = null): string
    {
        $words = [self::NAME => $this->customer?->name ?? 'Customer name'];
        if ($this->campaign instanceof Automation && $this->campaign->isAboutOrders()) {
            $words[self::ORDER] = $this->order?->order_number ?? 'ORD-EXAMPLE';
        }

        return strtr($text, $escape ? array_map(fn ($word) => $escape($word), $words) : $words);
    }

    /** Signed without the host, like invitations: made in the queue, where the store's host isn't known to route(). */
    private function unsubscribeUrl(): ?string
    {
        return $this->customer ? TenantUrl::forTenant($this->tenant, URL::signedRoute('storefront.unsubscribe', ['customer' => $this->customer->id], absolute: false)) : null;
    }
}
