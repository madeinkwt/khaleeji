<x-layouts.app :title="__('app.verify')" :no-tabs="true">
  <x-topbar :back="route('login')" :cart="false"/>
  <div class="hero-auth">
    <x-logo :size="64"/>
    <h1>{{ __('app.verify_title') }}</h1>
    <p class="muted" style="margin:0">{!! __($channel === 'whatsapp' ? 'app.verify_sub_whatsapp' : 'app.verify_sub', ['phone' => '<span class="ltr">'.e($phone).'</span>']) !!}</p>
  </div>
  <form method="post" action="{{ route('verify') }}" class="glass card stack">
    @csrf
    <input name="code" class="input otp" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="4" placeholder="••••" required autofocus>
    @error('code')<span class="error">{{ $message }}</span>@enderror
    <button class="btn btn-block">{{ __('app.verify') }}</button>
    @if (config('khaleeji.otp_demo'))<p class="muted small" style="margin:0;text-align:center">{{ __('app.otp_demo_hint') }}</p>@endif
  </form>
  <form method="post" action="{{ route('login') }}" class="row-between">
    @csrf <input type="hidden" name="phone" value="{{ substr(session('otp_phone'), 3) }}"><input type="hidden" name="channel" value="{{ $channel }}">
    <a class="muted small" href="{{ route('login') }}">{{ __('app.change_number') }}</a>
    <button class="btn btn-ghost btn-sm">{{ __('app.resend') }}</button>
  </form>
</x-layouts.app>
