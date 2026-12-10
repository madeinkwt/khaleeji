<x-layouts.app :title="__('app.login')" :no-tabs="true">
  <x-topbar :back="route('home')" :cart="false"/>
  <div class="hero-auth">
    <x-logo :size="72"/>
    <h1>{{ __('app.login_title') }}</h1>
    <p class="muted" style="margin:0">{{ __('app.login_sub') }}</p>
  </div>
  <form method="post" action="{{ route('login') }}" class="glass card stack">
    @csrf
    <div class="field">
      <label for="phone">{{ __('app.mobile') }}</label>
      <div class="phone-input" dir="ltr">
        <span class="cc">+965</span>
        <input id="phone" name="phone" class="input" type="tel" inputmode="numeric" autocomplete="tel-national" maxlength="8" placeholder="5XXXXXXX" value="{{ old('phone') }}" required autofocus>
      </div>
      @error('phone')<span class="error">{{ $message }}</span>@enderror
    </div>
    @foreach ($channels as $channel)
      @if ($channel === 'whatsapp')
        <button class="btn btn-block btn-wa" name="channel" value="whatsapp"><x-ico name="chat" :size="20"/>{{ __('app.send_whatsapp') }}</button>
      @else
        <button class="btn btn-block {{ $loop->first ? '' : 'btn-ghost' }}" name="channel" value="sms">{{ count($channels) > 1 ? __('app.send_sms') : __('app.send_code') }}</button>
      @endif
    @endforeach
    @if (config('khaleeji.otp_demo'))<p class="muted small" style="margin:0;text-align:center">{{ __('app.otp_demo_hint') }}</p>@endif
  </form>
  <a class="muted small" style="text-align:center" href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">{{ __('app.switch_lang') }}</a>
</x-layouts.app>
