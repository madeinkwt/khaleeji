<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Plain-text login codes through Kapso's Meta proxy.
 *
 * POST {base}/{version}/{phone_number_id}/messages
 * Header: X-API-Key
 * https://docs.kapso.ai/api/meta/whatsapp/messages/send-a-message
 *
 * The sandbox number cannot send templates, and it only delivers to phones
 * with an active sandbox session.
 */
class KapsoOtp implements OtpDelivery
{
    public static function configured(): bool
    {
        return filled(config('services.kapso.key')) && filled(config('services.kapso.phone_number_id'));
    }

    /** Kuwaiti number in international form, e.g. +96555551234. */
    public static function international(string $phone): string
    {
        return '+'.ltrim($phone, '+');
    }

    /** Arabic then English, with the code and how long it stays valid. */
    public static function text(string $code, int $minutes): string
    {
        $replace = ['code' => $code, 'minutes' => $minutes];

        return trans('app.otp_whatsapp', $replace, 'ar')."\n\n".trans('app.otp_whatsapp', $replace, 'en');
    }

    public function send(string $phone, string $code, string $locale): OtpDeliveryResult
    {
        if (! static::configured()) {
            Log::warning('Kapso OTP is not configured', ['phone' => $phone]);

            return new OtpDeliveryResult(false, 'unavailable');
        }

        $cfg = config('services.kapso');
        $to = static::international($phone);
        $url = rtrim((string) $cfg['base_url'], '/').'/'.$cfg['version'].'/'.rawurlencode((string) $cfg['phone_number_id']).'/messages';

        try {
            $response = Http::withHeaders(['X-API-Key' => $cfg['key']])
                ->acceptJson()
                ->asJson()
                ->timeout(10)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $to,
                    'type' => 'text',
                    'text' => [
                        'body' => static::text($code, Otp::ttlMinutes()),
                    ],
                ]);
        } catch (Throwable $e) {
            Log::warning('Kapso OTP failed', ['phone' => $phone, 'error' => $e->getMessage()]);

            return new OtpDeliveryResult(false, 'rejected');
        }

        if ($response->successful() && ! $response->json('error')) {
            return new OtpDeliveryResult(true);
        }

        $body = $response->body();
        $sandbox = str_contains(strtolower($body), 'sandbox');
        Log::warning('Kapso OTP failed', [
            'phone' => $phone,
            'status' => $response->status(),
            'error' => $response->json('error') ?? mb_substr($body, 0, 500),
        ]);

        return new OtpDeliveryResult(false, $sandbox ? 'sandbox' : 'rejected');
    }
}
