<?php

namespace App\Mail\Staff;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Texts only: the link is made during the owner's request, on the store's own address. */
class StaffInvitation extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $storeName,
        public string $inviterName,
        public string $staffName,
        public string $url,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "You are invited to help run {$this->storeName}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.staff.invitation');
    }
}
