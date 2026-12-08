<?php

namespace App\Mail\Marketing;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A message from the marketing site's contact form, delivered to the
 * platform's support inbox. Sent synchronously so it never waits on a
 * queue worker; Reply-To is the visitor so support can answer directly.
 */
class ContactMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $body,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: 'Contact form: message from ' . $this->senderName,
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.marketing.contact');
    }
}
