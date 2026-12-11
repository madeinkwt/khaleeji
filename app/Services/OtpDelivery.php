<?php

namespace App\Services;

interface OtpDelivery
{
    /**
     * Deliver a login code. `$phone` is the normalised Kuwaiti number (965XXXXXXXX).
     * `$error` on failure is `sandbox`, `unavailable`, or `rejected`.
     */
    public function send(string $phone, string $code, string $locale): OtpDeliveryResult;
}
