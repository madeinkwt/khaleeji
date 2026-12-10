<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Present;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Otp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function sendCode(Request $request)
    {
        $phone = Otp::normalise((string) $request->input('phone'));
        if (! $phone) {
            return response()->json(['message' => __('app.invalid_phone'), 'errors' => ['phone' => [__('app.invalid_phone')]]], 422);
        }
        $key = 'otp:'.$phone.':'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json(['message' => __('app.too_many')], 429);
        }
        RateLimiter::hit($key, 60);
        $channel = Otp::channel($request->input('channel'));
        if (! Otp::send($phone, $channel)) {
            return response()->json(['message' => __('app.otp_send_failed')], 503);
        }

        return response()->json(['phone' => $phone, 'channel' => $channel, 'demo' => (bool) config('khaleeji.otp_demo')]);
    }

    public function verify(Request $request)
    {
        $phone = Otp::normalise((string) $request->input('phone'));
        $code = preg_replace('/\D/', '', (string) $request->input('code'));
        if (! $phone || ! Otp::verify($phone, $code)) {
            return response()->json(['message' => __('app.invalid_code'), 'errors' => ['code' => [__('app.invalid_code')]]], 422);
        }

        $user = User::firstOrCreate(['phone' => $phone], ['locale' => app()->getLocale()]);
        $user->forceFill(['phone_verified_at' => now()])->save();
        $token = $user->createToken(substr((string) $request->input('device_name', 'mobile'), 0, 60))->plainTextToken;

        return response()->json(['token' => $token, 'user' => Present::user($user->fresh())]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }
}
