<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class Otp
{
    /** Normalise a Kuwaiti mobile to 965XXXXXXXX, or null if invalid. */
    public static function normalise(string $input): ?string
    {
        $digits = preg_replace('/\D/', '', strtr($input, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));
        if (str_starts_with($digits, '00965')) {
            $digits = substr($digits, 5);
        } elseif (str_starts_with($digits, '965') && strlen($digits) === 11) {
            $digits = substr($digits, 3);
        }

        // Kuwaiti mobiles are 8 digits starting with 4, 5, 6 or 9.
        return preg_match('/^[4569]\d{7}$/', $digits) ? '965'.$digits : null;
    }

    /** Login code channels offered to customers, in display order. */
    public static function channels(): array
    {
        $channels = array_values(array_intersect(
            array_map('trim', explode(',', (string) config('khaleeji.otp_channels'))),
            ['whatsapp', 'sms'],
        ));

        return $channels ?: ['sms'];
    }

    /** The requested channel if it is offered, otherwise the first offered one. */
    public static function channel(?string $requested): string
    {
        return in_array($requested, static::channels(), true) ? $requested : static::channels()[0];
    }

    /** demo (fixed 1234), kapso (sandbox plain text), or meta (Cloud API template). */
    public static function provider(): string
    {
        $provider = (string) config('khaleeji.otp_provider', 'demo');

        return in_array($provider, ['demo', 'kapso', 'meta'], true) ? $provider : 'demo';
    }

    public static function demo(): bool
    {
        return static::provider() === 'demo';
    }

    /** Code length for a real provider. Demo mode always sends 1234. */
    public static function length(): int
    {
        return max(4, min(6, (int) config('khaleeji.otp_length', 4)));
    }

    public static function ttlMinutes(): int
    {
        return max(1, (int) config('khaleeji.otp_ttl_minutes', 5));
    }

    public static function maxAttempts(): int
    {
        return max(1, (int) config('khaleeji.otp_max_attempts', 5));
    }

    public static function resendSeconds(): int
    {
        return max(1, (int) config('khaleeji.otp_resend_seconds', 60));
    }

    public static function delivery(): OtpDelivery
    {
        return static::provider() === 'kapso' ? app(KapsoOtp::class) : app(MetaOtp::class);
    }

    /** Create a fresh code and deliver it. Failures leave no live code and do not start the cooldown. */
    public static function send(string $phone, string $channel = 'sms'): OtpSendResult
    {
        if ($blocked = static::blocked($phone)) {
            return $blocked;
        }

        $code = static::demo() ? '1234' : static::code();
        OtpCode::where('phone', $phone)->whereNull('used_at')->delete();
        OtpCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(static::ttlMinutes()),
        ]);

        if ($channel === 'whatsapp') {
            $delivery = static::delivery()->send($phone, $code, app()->getLocale());
            if (! $delivery->sent) {
                OtpCode::where('phone', $phone)->whereNull('used_at')->delete();

                return OtpSendResult::failed($delivery->error ?? 'rejected');
            }
        } else {
            app(SmsSender::class)->send($phone, __('app.otp_sms', ['code' => $code]));
        }

        static::markSent($phone);

        return OtpSendResult::sent(static::resendSeconds());
    }

    /**
     * ok, invalid (wrong or missing), expired, or locked (too many guesses).
     */
    public static function check(string $phone, string $code): string
    {
        $otp = OtpCode::where('phone', $phone)->whereNull('used_at')->latest('id')->first();
        if (! $otp) {
            return 'invalid';
        }
        if ($otp->expires_at->isPast()) {
            return 'expired';
        }
        if ($otp->attempts >= static::maxAttempts()) {
            return 'locked';
        }
        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return $otp->attempts >= static::maxAttempts() ? 'locked' : 'invalid';
        }
        $otp->update(['used_at' => now()]);

        return 'ok';
    }

    public static function verify(string $phone, string $code): bool
    {
        return static::check($phone, $code) === 'ok';
    }

    private static function code(): string
    {
        $length = static::length();

        return str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
    }

    private static function blocked(string $phone): ?OtpSendResult
    {
        $rateKey = 'otp-rate:'.$phone;
        $max = max(1, (int) config('khaleeji.otp_rate_max', 5));
        if (RateLimiter::tooManyAttempts($rateKey, $max)) {
            return OtpSendResult::failed('rate_limit', RateLimiter::availableIn($rateKey));
        }
        $coolKey = 'otp-cool:'.$phone;
        if (RateLimiter::tooManyAttempts($coolKey, 1)) {
            return OtpSendResult::failed('cooldown', RateLimiter::availableIn($coolKey));
        }

        return null;
    }

    private static function markSent(string $phone): void
    {
        $decay = max(1, (int) config('khaleeji.otp_rate_decay', 600));
        RateLimiter::hit('otp-rate:'.$phone, $decay);
        RateLimiter::hit('otp-cool:'.$phone, static::resendSeconds());
    }
}
