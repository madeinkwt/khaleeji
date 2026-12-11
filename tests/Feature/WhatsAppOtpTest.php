<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'khaleeji.otp_provider' => 'demo',
            'khaleeji.otp_demo' => true,
            'khaleeji.otp_channels' => 'whatsapp,sms',
            'services.whatsapp.token' => 'test-token',
            'services.whatsapp.phone_number_id' => '1234567890',
            'services.whatsapp.otp_template' => 'khaleeji_login',
            'services.whatsapp.graph_version' => 'v23.0',
        ]);
    }

    public function test_api_sends_the_code_with_the_whatsapp_authentication_template(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

        $this->postJson('/api/v1/auth/send-code', ['phone' => '55551234', 'channel' => 'whatsapp'], ['Accept-Language' => 'ar'])
            ->assertOk()
            ->assertJson(['phone' => '96555551234', 'channel' => 'whatsapp']);

        Http::assertSent(function (Request $request) {
            $template = $request['template'];

            return $request->url() === 'https://graph.facebook.com/v23.0/1234567890/messages'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request['to'] === '96555551234'
                && $template['name'] === 'khaleeji_login'
                && $template['language']['code'] === 'ar'
                && $template['components'][0]['parameters'][0]['text'] === '1234'
                && $template['components'][1]['sub_type'] === 'url'
                && $template['components'][1]['parameters'][0]['text'] === '1234';
        });

        $this->postJson('/api/v1/auth/verify', ['phone' => '55551234', 'code' => '1234'])->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_api_reports_when_whatsapp_rejects_the_message(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid template']], 400)]);

        $this->postJson('/api/v1/auth/send-code', ['phone' => '55551234', 'channel' => 'whatsapp'])->assertStatus(503);
    }

    public function test_sms_channel_does_not_call_whatsapp(): void
    {
        Http::fake();

        $this->postJson('/api/v1/auth/send-code', ['phone' => '55551234', 'channel' => 'sms'])
            ->assertOk()
            ->assertJson(['channel' => 'sms']);

        Http::assertNothingSent();
    }

    public function test_config_lists_the_offered_channels(): void
    {
        $this->getJson('/api/v1/config')->assertOk()->assertJson([
            'otp_channels' => ['whatsapp', 'sms'],
            'otp_demo' => true,
            'otp_provider' => 'demo',
        ]);
    }

    public function test_web_login_offers_whatsapp_and_remembers_the_channel_for_verify(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

        $this->get('/login')->assertOk()->assertSee('value="whatsapp"', false)->assertSee('value="sms"', false);

        $this->post('/login', ['phone' => '55551234', 'channel' => 'whatsapp'])->assertRedirect('/verify');
        $this->get('/verify')->assertOk()->assertSee(__('app.verify_sub_whatsapp', ['phone' => '']), false);
        Http::assertSentCount(1);
    }
}
