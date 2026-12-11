<?php

namespace App\Services;

/** WhatsApp Cloud API authentication template. Used when OTP_PROVIDER=meta, and by demo mode. */
class MetaOtp implements OtpDelivery
{
    public function send(string $phone, string $code, string $locale): OtpDeliveryResult
    {
        $sent = app(WhatsAppOtp::class)->send($phone, $code, $locale);

        return new OtpDeliveryResult($sent, $sent ? null : 'rejected');
    }
}
