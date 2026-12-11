<?php

namespace App\Services;

/** Outcome of asking for a login code, including cooldown and provider failures. */
class OtpSendResult
{
    public function __construct(
        public bool $ok,
        public ?string $error = null,
        public int $retryAfter = 0,
        public int $resendAfter = 0,
    ) {}

    public static function sent(int $resendAfter): self
    {
        return new self(true, resendAfter: $resendAfter);
    }

    public static function failed(string $error, int $retryAfter = 0): self
    {
        return new self(false, $error, $retryAfter);
    }

    public function message(): string
    {
        return match ($this->error) {
            'cooldown' => __('app.otp_cooldown', ['seconds' => max(1, $this->retryAfter)]),
            'rate_limit' => __('app.otp_rate_limit'),
            'sandbox' => __('app.otp_sandbox'),
            default => __('app.otp_send_failed'),
        };
    }

    public function httpStatus(): int
    {
        return match ($this->error) {
            'cooldown', 'rate_limit' => 429,
            'sandbox' => 422,
            default => 503,
        };
    }
}
