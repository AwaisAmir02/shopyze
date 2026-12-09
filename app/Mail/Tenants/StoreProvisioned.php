<?php

namespace App\Mail\Tenants;

use App\Models\ClientUser;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StoreProvisioned extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Tenant $tenant,
        public ClientUser $owner,
        public string $loginUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your GetShopyze store \"{$this->tenant->name}\" is ready",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tenants.provisioned',
        );
    }
}
