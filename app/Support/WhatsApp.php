<?php

namespace App\Support;

/** A store's WhatsApp: people type a number, tenants.whatsapp_url keeps the link that opens a chat with it. */
final class WhatsApp
{
    /** "+92 300 1234567" => "https://wa.me/923001234567". Null when it isn't a number with its country code. */
    public static function url(string $text): ?string
    {
        $digits = self::number($text) ?? (preg_match('/^[\s+()\d.-]+$/', $text) ? preg_replace('/^00/', '', preg_replace('/\D/', '', $text)) : '');

        // A number inside its country starts with 0, and no country code does.
        return preg_match('/^[1-9]\d{7,14}$/', $digits) ? "https://wa.me/{$digits}" : null;
    }

    /** The digits in a link to a chat. Null for another link, such as that of a group. */
    public static function number(?string $url): ?string
    {
        return preg_match('~^https?://(?:wa\.me/|(?:api|web)\.whatsapp\.com/send/?\?(?:.*&)?phone=)(?:\+|%2B)?(\d{8,15})(?!\d)~i', trim((string) $url), $match) ? $match[1] : null;
    }
}
