<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Password reset email shared by all three portals. The caller supplies the
 * absolute reset URL, built from the request the reset was asked for on, so
 * a tenant's link always points at that tenant's own domain.
 *
 * Deliberately not queued: the link must be built while the tenant request
 * is still in scope, and resets should not wait on a queue worker.
 */
class ResetPasswordLink extends Notification
{
    use Queueable;

    public function __construct(
        public string $url,
        public string $portalName,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Reset your {$this->portalName} password")
            ->line("We received a request to reset the password for your {$this->portalName} account.")
            ->action('Reset Password', $this->url)
            ->line('This link expires in 60 minutes.')
            ->line('If you did not request a password reset, you can ignore this email.');
    }
}
