<?php

// demo keeps the fixed code 1234. kapso sends plain text through the Kapso sandbox.
// meta sends the WhatsApp Cloud API authentication template. OTP_PROVIDER wins over OTP_DEMO.
$otpProvider = env('OTP_PROVIDER');
if (! is_string($otpProvider) || ! in_array($otpProvider, ['demo', 'kapso', 'meta'], true)) {
    $otpProvider = filter_var(env('OTP_DEMO', true), FILTER_VALIDATE_BOOLEAN) ? 'demo' : 'meta';
}

return [
    'otp_provider' => $otpProvider,

    // True only while the provider is demo, so existing checks keep working.
    'otp_demo' => $otpProvider === 'demo',

    // Login code channels offered to customers, comma separated, first is the default: whatsapp, sms.
    'otp_channels' => env('OTP_CHANNELS', 'whatsapp,sms'),

    // Real codes are this many digits (4, 5 or 6). Demo mode always uses 1234.
    'otp_length' => (int) env('OTP_LENGTH', 4),

    'otp_ttl_minutes' => 5,
    'otp_max_attempts' => 5,
    'otp_resend_seconds' => 60,
    'otp_rate_max' => 5,
    'otp_rate_decay' => 600,

    // Payment gateway for KNET / card / Apple Pay. "demo" simulates the payment page.
    'payment_gateway' => env('PAYMENT_GATEWAY', 'demo'),

    'currency' => 'KWD',
];
