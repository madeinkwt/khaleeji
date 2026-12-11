<x-layouts.app :title="__('app.terms')">
  <x-topbar :title="__('app.terms')" :back="auth()->check() ? route('account') : route('landing')"/>
  @if (trim($body) !== '')
    <article class="glass card terms">{{ $body }}</article>
  @else
    <div class="glass empty"><x-ico name="receipt" :size="48"/>{{ __('app.terms_empty') }}</div>
  @endif
</x-layouts.app>
