<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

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

    /** Create a fresh code and deliver it; false when the provider rejected the message. */
    public static function send(string $phone, string $channel = 'sms'): bool
    {
        $code = config('khaleeji.otp_demo') ? '1234' : (string) random_int(1000, 9999);
        OtpCode::where('phone', $phone)->whereNull('used_at')->delete();
        OtpCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
        ]);

        if ($channel === 'whatsapp') {
            return app(WhatsAppOtp::class)->send($phone, $code, app()->getLocale());
        }

        app(SmsSender::class)->send($phone, __('app.otp_sms', ['code' => $code]));

        return true;
    }

    public static function verify(string $phone, string $code): bool
    {
        $otp = OtpCode::where('phone', $phone)->whereNull('used_at')->latest()->first();
        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5) {
            return false;
        }
        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }
        $otp->update(['used_at' => now()]);

        return true;
    }
}
