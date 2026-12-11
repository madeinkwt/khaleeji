<?php

namespace App\Services;

class OtpDeliveryResult
{
    public function __construct(public bool $sent, public ?string $error = null) {}
}
