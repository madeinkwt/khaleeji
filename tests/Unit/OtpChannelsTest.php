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

    public function test_unknown_provider_stays_on_demo_and_length_stays_between_4_and_6(): void
    {
        config(['khaleeji.otp_provider' => 'kapso']);
        $this->assertSame('kapso', Otp::provider());
        $this->assertFalse(Otp::demo());

        config(['khaleeji.otp_provider' => 'pigeon']);
        $this->assertSame('demo', Otp::provider());
        $this->assertTrue(Otp::demo());

        config(['khaleeji.otp_length' => 9]);
        $this->assertSame(6, Otp::length());
        config(['khaleeji.otp_length' => 1]);
        $this->assertSame(4, Otp::length());
    }

    public function test_normalises_kuwaiti_numbers(): void
    {
        $this->assertSame('96555551234', Otp::normalise('+965 5555 1234'));
        $this->assertSame('96599991234', Otp::normalise('٩٩٩٩١٢٣٤'));
        $this->assertNull(Otp::normalise('12345678'));
    }
}
