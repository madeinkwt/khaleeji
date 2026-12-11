<?php

use App\Services\Inbox;

if (! function_exists('money')) {
    /** Format a KWD amount with 3 decimals. */
    function money($amount): string
    {
        return number_format((float) $amount, 3);
    }
}

if (! function_exists('whatsapp_url')) {
    /** wa.me link for a phone number, or null when it has no digits. */
    function whatsapp_url(?string $number): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number);

        return $digits !== '' ? 'https://wa.me/'.$digits : null;
    }
}

if (! function_exists('unread_notifications')) {
    /** Unread promo count for the signed-in customer, or for a guest via the session. */
    function unread_notifications(): int
    {
        // Not once(): that helper is process-wide, so a later request in the same
        // PHP process (tests, or a long-lived worker) would keep a stale count.
        return Inbox::unread(auth()->user(), sessionForGuests: true);
    }
}
