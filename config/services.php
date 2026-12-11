<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Kapso WhatsApp proxy. The sandbox sends plain text only, with header X-API-Key.
    // POST {base_url}/{version}/{phone_number_id}/messages
    'kapso' => [
        'key' => env('KAPSO_API_KEY'),
        'phone_number_id' => env('KAPSO_PHONE_NUMBER_ID'),
        'base_url' => env('KAPSO_BASE_URL', 'https://api.kapso.ai/meta/whatsapp'),
        'version' => 'v24.0',
    ],

    // WhatsApp Business Cloud API (Meta) for login codes. Used when OTP_PROVIDER=meta.
    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'otp_template' => env('WHATSAPP_OTP_TEMPLATE', 'khaleeji_login'),
        'lang_ar' => env('WHATSAPP_OTP_LANG_AR', 'ar'),
        'lang_en' => env('WHATSAPP_OTP_LANG_EN', 'en'),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v23.0'),
    ],

];
