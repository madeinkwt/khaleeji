<?php

return [
    // Every OTP is 1234 while this is on. Turn it off once WhatsApp or SMS delivery is connected.
    'otp_demo' => env('OTP_DEMO', true),

    // Login code channels offered to customers, comma separated, first is the default: whatsapp, sms.
    'otp_channels' => env('OTP_CHANNELS', 'whatsapp,sms'),

    // Payment gateway for KNET / card / Apple Pay. "demo" simulates the payment page.
    'payment_gateway' => env('PAYMENT_GATEWAY', 'demo'),

    'currency' => 'KWD',
];
