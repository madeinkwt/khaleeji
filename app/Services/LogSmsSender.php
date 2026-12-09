<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/** Writes SMS to the log until a Kuwaiti SMS provider is connected. */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("SMS to {$phone}: {$message}");
    }
}
