<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class KapsoOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'khaleeji.otp_provider' => 'kapso',
            'khaleeji.otp_demo' => false,
            'khaleeji.otp_channels' => 'whatsapp,sms',
            'khaleeji.otp_length' => 4,
            'services.kapso.key' => 'kapso-test-key',
            'services.kapso.phone_number_id' => '647015955153740',
            'services.kapso.base_url' => 'https://api.kapso.ai/meta/whatsapp',
            'services.kapso.version' => 'v24.0',
        ]);
        app()->setLocale('en');
    }

    public function test_api_sends_a_bilingual_code_through_kapso_and_stores_only_the_hash(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.kapso.ai/*' => Http::response(['messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.1']]]),
        ]);

        $this->postJson('/api/v1/auth/send-code', ['phone' => '55551234', 'channel' => 'whatsapp'], ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJson([
                'phone' => '96555551234',
                'channel' => 'whatsapp',
                'demo' => false,
                'code_length' => 4,
                'resend_after' => 60,
                'expires_in' => 300,
            ]);

        $code = null;
        Http::assertSent(function (Request $request) use (&$code) {
            $body = $request['text']['body'];
            preg_match('/\b(\d{4})\b/', $body, $matches);
            $code = $matches[1] ?? null;

            return $request->url() === 'https://api.kapso.ai/meta/whatsapp/v24.0/647015955153740/messages'
                && $request->hasHeader('X-API-Key', 'kapso-test-key')
                && ! $request->hasHeader('Authorization')
                && $request['messaging_product'] === 'whatsapp'
                && $request['recipient_type'] === 'individual'
                && $request['to'] === '+96555551234'
                && $request['type'] === 'text'
                && $code !== null
                && str_contains($body, 'رمز الدخول إلى خليجي: '.$code)
                && str_contains($body, 'Your Khaleeji login code: '.$code)
                && str_contains($body, '5');
        });

        $row = OtpCode::where('phone', '96555551234')->first();
        $this->assertNotNull($row);
        $this->assertNotSame($code, $row->code_hash);
        $this->assertTrue(Hash::check($code, $row->code_hash));
        $this->assertTrue($row->expires_at->gt(now()->addMinutes(4)));
        $this->assertTrue($row->expires_at->lte(now()->addMinutes(5)->addSecond()));

        $this->postJson('/api/v1/auth/verify', ['phone' => '55551234', 'code' => $code])->assertOk()->assertJsonStructure(['token', 'user']);
        $this->postJson('/api/v1/auth/verify', ['phone' => '55551234', 'code' => $code])->assertStatus(422);

        $this->getJson('/api/v1/config')->assertOk()->assertJson(['otp_demo' => false, 'otp_provider' => 'kapso']);
    }

    public function test_api_explains_a_missing_sandbox_session_in_both_languages_and_logs_it(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.kapso.ai/*' => Http::response(['error' => ['message' => 'Active sandbox session required to send messages']], 400),
        ]);
        $logged = [];
        Log::listen(function (MessageLogged $event) use (&$logged) {
            $logged[] = $event;
        });

        $this->postJson('/api/v1/auth/send-code', ['phone' => '55551234', 'channel' => 'whatsapp'], ['Accept-Language' => 'ar'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('app.otp_sandbox', [], 'ar'));

        $this->postJson('/api/v1/auth/send-code', ['phone' => '55551234', 'channel' => 'whatsapp'], ['Accept-Language' => 'en'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('app.otp_sandbox', [], 'en'));

        $this->assertNull(OtpCode::where('phone', '96555551234')->first());
        $failure = collect($logged)->first(fn ($event) => $event->level === 'warning' && $event->message === 'Kapso OTP failed');
        $this->assertNotNull($failure);
        $this->assertSame('96555551234', $failure->context['phone']);
        $this->assertSame(400, $failure->context['status']);
        $this->assertStringContainsString('sandbox', strtolower(json_encode($failure->context['error'])));
    }

    public function test_api_reports_a_generic_kapso_failure(): void
    {
        Http::fake(['api.kapso.ai/*' => Http::response(['error' => ['message' => 'Something else']], 500)]);

        $this->postJson('/api/v1/auth/send-code', ['phone' => '55551234', 'channel' => 'whatsapp'], ['Accept-Language' => 'en'])
            ->assertStatus(503)
            ->assertJsonPath('message', __('app.otp_send_failed', [], 'en'));
    }

    public function test_wrong_code_is_rejected_and_the_right_one_still_works(): void
    {
        $code = $this->sendCode('55552001');
        $wrong = $code === '0000' ? '1111' : '0000';

        $this->postJson('/api/v1/auth/verify', ['phone' => '55552001', 'code' => $wrong], ['Accept-Language' => 'en'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('app.invalid_code', [], 'en'));

        $this->postJson('/api/v1/auth/verify', ['phone' => '55552001', 'code' => $code])->assertOk();
    }

    public function test_expired_code_is_rejected(): void
    {
        $code = $this->sendCode('55552002');
        $this->travel(6)->minutes();

        $this->postJson('/api/v1/auth/verify', ['phone' => '55552002', 'code' => $code], ['Accept-Language' => 'en'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('app.otp_expired', [], 'en'));
    }

    public function test_too_many_wrong_attempts_lock_the_code(): void
    {
        $code = $this->sendCode('55552003');
        $wrong = $code === '0000' ? '1111' : '0000';

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/v1/auth/verify', ['phone' => '55552003', 'code' => $wrong], ['Accept-Language' => 'en'])
                ->assertStatus(422)
                ->assertJsonPath('message', __('app.invalid_code', [], 'en'));
        }

        $this->postJson('/api/v1/auth/verify', ['phone' => '55552003', 'code' => $wrong], ['Accept-Language' => 'en'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('app.otp_locked', [], 'en'));

        $this->postJson('/api/v1/auth/verify', ['phone' => '55552003', 'code' => $code], ['Accept-Language' => 'en'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('app.otp_locked', [], 'en'));
    }

    public function test_resend_cooldown_and_per_number_rate_limit(): void
    {
        config(['khaleeji.otp_rate_max' => 3]);
        Http::fake(['api.kapso.ai/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

        $this->postJson('/api/v1/auth/send-code', ['phone' => '55552004', 'channel' => 'whatsapp'])->assertOk();

        $again = $this->postJson('/api/v1/auth/send-code', ['phone' => '55552004', 'channel' => 'whatsapp'], ['Accept-Language' => 'en']);
        $again->assertStatus(429);
        $retry = $again->json('retry_after');
        $this->assertGreaterThan(0, $retry);
        $again->assertJsonPath('message', __('app.otp_cooldown', ['seconds' => $retry], 'en'));

        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/send-code', ['phone' => '55552004', 'channel' => 'whatsapp'])->assertOk();
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/send-code', ['phone' => '55552004', 'channel' => 'whatsapp'])->assertOk();
        $this->travel(61)->seconds();

        $this->postJson('/api/v1/auth/send-code', ['phone' => '55552004', 'channel' => 'whatsapp'], ['Accept-Language' => 'en'])
            ->assertStatus(429)
            ->assertJsonPath('message', __('app.otp_rate_limit', [], 'en'));
    }

    public function test_sms_channel_does_not_call_kapso_and_demo_mode_stays_on_1234(): void
    {
        Http::fake();

        $this->postJson('/api/v1/auth/send-code', ['phone' => '55552005', 'channel' => 'sms'])
            ->assertOk()
            ->assertJson(['channel' => 'sms', 'demo' => false]);
        Http::assertNothingSent();

        config([
            'khaleeji.otp_provider' => 'demo',
            'khaleeji.otp_demo' => true,
            'services.whatsapp.token' => null,
            'services.whatsapp.phone_number_id' => null,
        ]);
        $this->postJson('/api/v1/auth/send-code', ['phone' => '55552006', 'channel' => 'whatsapp'])
            ->assertOk()
            ->assertJson(['demo' => true]);
        $this->postJson('/api/v1/auth/verify', ['phone' => '55552006', 'code' => '1234'])->assertOk();
        Http::assertNothingSent();
    }

    public function test_web_login_shows_the_sandbox_message_and_a_resend_timer(): void
    {
        Http::fake([
            'api.kapso.ai/*' => Http::sequence()
                ->push(['error' => ['message' => 'Active sandbox session required to send messages']], 400)
                ->push(['messages' => [['id' => 'wamid.1']]], 200),
        ]);

        $this->from('/login')
            ->post('/login', ['phone' => '55552007', 'channel' => 'whatsapp'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['phone' => __('app.otp_sandbox', [], 'ar')]);

        $this->followingRedirects()
            ->post('/login', ['phone' => '55552007', 'channel' => 'whatsapp'])
            ->assertOk()
            ->assertSee('x-data', false)
            ->assertSee(__('app.resend', [], 'ar'), false);
    }

    /** @return string the code Kapso was asked to send */
    private function sendCode(string $local): string
    {
        Http::fake(['api.kapso.ai/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);
        $this->postJson('/api/v1/auth/send-code', ['phone' => $local, 'channel' => 'whatsapp'])->assertOk();

        $code = null;
        Http::assertSent(function (Request $request) use (&$code) {
            preg_match('/\b(\d{4})\b/', (string) $request['text']['body'], $matches);
            $code = $matches[1] ?? null;

            return $code !== null;
        });

        return $code;
    }
}
