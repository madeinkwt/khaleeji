<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Present;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Otp;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function sendCode(Request $request)
    {
        $phone = Otp::normalise((string) $request->input('phone'));
        if (! $phone) {
            return response()->json(['message' => __('app.invalid_phone'), 'errors' => ['phone' => [__('app.invalid_phone')]]], 422);
        }
        $channel = Otp::channel($request->input('channel'));
        $result = Otp::send($phone, $channel);
        if (! $result->ok) {
            return response()->json([
                'message' => $result->message(),
                'retry_after' => $result->retryAfter,
                'errors' => ['phone' => [$result->message()]],
            ], $result->httpStatus());
        }

        return response()->json([
            'phone' => $phone,
            'channel' => $channel,
            'demo' => Otp::demo(),
            'code_length' => Otp::demo() ? 4 : Otp::length(),
            'resend_after' => $result->resendAfter,
            'expires_in' => Otp::ttlMinutes() * 60,
        ]);
    }

    public function verify(Request $request)
    {
        $phone = Otp::normalise((string) $request->input('phone'));
        $code = preg_replace('/\D/', '', (string) $request->input('code'));
        $status = ($phone && $code !== '') ? Otp::check($phone, $code) : 'invalid';
        if ($status !== 'ok') {
            $key = match ($status) {
                'expired' => 'app.otp_expired',
                'locked' => 'app.otp_locked',
                default => 'app.invalid_code',
            };

            return response()->json(['message' => __($key), 'errors' => ['code' => [__($key)]]], 422);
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
