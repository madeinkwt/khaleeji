<x-layouts.app :title="__('app.verify')" :no-tabs="true">
  <x-topbar :back="route('login')" :cart="false"/>
  <div class="hero-auth">
    <x-logo :size="64"/>
    <h1>{{ __('app.verify_title') }}</h1>
    <p class="muted" style="margin:0">{!! __($channel === 'whatsapp' ? 'app.verify_sub_whatsapp' : 'app.verify_sub', ['phone' => '<span class="ltr">'.e($phone).'</span>']) !!}</p>
  </div>
  <form method="post" action="{{ route('verify') }}" class="glass card stack">
    @csrf
    <input name="code" class="input otp" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $codeLength }}" placeholder="••••" required autofocus>
    @error('code')<span class="error">{{ $message }}</span>@enderror
    <button class="btn btn-block">{{ __('app.verify') }}</button>
    @if (\App\Services\Otp::demo())<p class="muted small" style="margin:0;text-align:center">{{ __('app.otp_demo_hint') }}</p>@endif
  </form>
  @error('phone')<p class="error" style="text-align:center;margin:0">{{ $message }}</p>@enderror
  <form method="post" action="{{ route('login') }}" class="row-between"
        x-data="{ left: {{ (int) $resendAfter }} }" x-init="setInterval(() => { if (left > 0) left-- }, 1000)">
    @csrf <input type="hidden" name="phone" value="{{ substr(session('otp_phone'), 3) }}"><input type="hidden" name="channel" value="{{ $channel }}">
    <a class="muted small" href="{{ route('login') }}">{{ __('app.change_number') }}</a>
    <button class="btn btn-ghost btn-sm" type="submit" :disabled="left > 0"
            x-text="left > 0 ? {{ \Illuminate\Support\Js::from(__('app.resend_wait')) }} + ' ' + left : {{ \Illuminate\Support\Js::from(__('app.resend')) }}">{{ __('app.resend') }}</button>
  </form>
</x-layouts.app>
