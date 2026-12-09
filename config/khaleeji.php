<?php

return [
    // While no SMS provider is connected, every OTP is 1234 and is written to the log.
    'otp_demo' => env('OTP_DEMO', true),

    // Payment gateway for KNET / card / Apple Pay. "demo" simulates the payment page.
    'payment_gateway' => env('PAYMENT_GATEWAY', 'demo'),

    'currency' => 'KWD',
];
