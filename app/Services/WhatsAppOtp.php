<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends login codes through the WhatsApp Business Cloud API using an approved
 * "Authentication" message template with a copy-code button.
 */
class WhatsAppOtp
{
    public static function configured(): bool
    {
        return filled(config('services.whatsapp.token')) && filled(config('services.whatsapp.phone_number_id'));
    }

    public function send(string $phone, string $code, string $locale): bool
    {
        if (! static::configured()) {
            Log::info("WhatsApp OTP to {$phone}: {$code} (WhatsApp not configured)");

            return true;
        }

        $cfg = config('services.whatsapp');
        $response = Http::withToken($cfg['token'])
            ->acceptJson()
            ->timeout(10)
            ->post("https://graph.facebook.com/{$cfg['graph_version']}/{$cfg['phone_number_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'template',
                'template' => [
                    'name' => $cfg['otp_template'],
                    'language' => ['code' => $locale === 'en' ? $cfg['lang_en'] : $cfg['lang_ar']],
                    'components' => [
                        ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]],
                        // The copy-code button of an authentication template takes the code as its URL parameter.
                        ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $code]]],
                    ],
                ],
            ]);

        if ($response->failed()) {
            Log::warning('WhatsApp OTP failed', ['phone' => $phone, 'status' => $response->status(), 'error' => $response->json('error')]);

            return false;
        }

        return true;
    }
}
