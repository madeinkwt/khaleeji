<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Otp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login', ['channels' => Otp::channels()]);
    }

    public function sendCode(Request $request)
    {
        $phone = Otp::normalise((string) $request->input('phone'));
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => __('app.invalid_phone')]);
        }
        $channel = Otp::channel($request->input('channel'));
        $result = Otp::send($phone, $channel);
        if (! $result->ok) {
            return back()->withInput()->withErrors(['phone' => $result->message()]);
        }
        session(['otp_phone' => $phone, 'otp_channel' => $channel, 'otp_sent_at' => now()->timestamp]);

        return redirect()->route('verify');
    }

    public function showVerify()
    {
        $phone = session('otp_phone');
        abort_unless($phone, 302, '', ['Location' => route('login')]);

        $sentAt = (int) session('otp_sent_at', now()->timestamp);

        return view('auth.verify', [
            'phone' => '+965 '.substr($phone, 3),
            'channel' => session('otp_channel', 'sms'),
            'resendAfter' => max(0, Otp::resendSeconds() - (now()->timestamp - $sentAt)),
            'codeLength' => Otp::demo() ? 4 : Otp::length(),
        ]);
    }

    public function verify(Request $request)
    {
        $phone = session('otp_phone');
        if (! $phone) {
            return redirect()->route('login');
        }
        $code = preg_replace('/\D/', '', strtr((string) $request->input('code'), ['٠' => '0', '١' => '1', '٢' => '2',
            '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));
        $status = Otp::check($phone, $code);
        if ($status !== 'ok') {
            $key = match ($status) {
                'expired' => 'app.otp_expired',
                'locked' => 'app.otp_locked',
                default => 'app.invalid_code',
            };

            return back()->withErrors(['code' => __($key)]);
        }

        $user = User::firstOrCreate(['phone' => $phone], ['locale' => app()->getLocale()]);
        $user->forceFill(['phone_verified_at' => now()])->save();
        Auth::login($user, true);
        $request->session()->regenerate();
        session()->forget(['otp_phone', 'otp_channel', 'otp_sent_at']);

        return $user->name ? redirect()->intended(route('home')) : redirect()->route('welcome');
    }

    public function showWelcome()
    {
        return view('auth.welcome');
    }

    public function saveWelcome(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80']);
        $request->user()->update($data);

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        $cart = session('cart');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function lang(Request $request, string $locale)
    {
        $locale = $locale === 'en' ? 'en' : 'ar';
        session(['locale' => $locale]);
        $request->user()?->update(['locale' => $locale]);

        return back();
    }
}
