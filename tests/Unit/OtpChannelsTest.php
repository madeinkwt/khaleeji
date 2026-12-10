<?php

namespace Tests\Unit;

use App\Services\Otp;
use Tests\TestCase;

class OtpChannelsTest extends TestCase
{
    public function test_channels_follow_config_order_and_drop_unknown_values(): void
    {
        config(['khaleeji.otp_channels' => 'sms, whatsapp, pigeon']);

        $this->assertSame(['sms', 'whatsapp'], Otp::channels());
        $this->assertSame('whatsapp', Otp::channel('whatsapp'));
        $this->assertSame('sms', Otp::channel('pigeon'));
        $this->assertSame('sms', Otp::channel(null));
    }

    public function test_falls_back_to_sms_when_nothing_valid_is_configured(): void
    {
        config(['khaleeji.otp_channels' => '']);

        $this->assertSame(['sms'], Otp::channels());
    }

    public function test_normalises_kuwaiti_numbers(): void
    {
        $this->assertSame('96555551234', Otp::normalise('+965 5555 1234'));
        $this->assertSame('96599991234', Otp::normalise('٩٩٩٩١٢٣٤'));
        $this->assertNull(Otp::normalise('12345678'));
    }
}
