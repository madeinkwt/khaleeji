@php
  $r = request()->route()?->getName() ?? '';
  $count = \App\Services\Cart::count();
  $links = [
    ['home', 'app.home', $r === 'home'],
    ['shop', 'app.shop', str_starts_with($r, 'shop') && request('for') !== 'mosque'],
    ['mosques', 'app.mosques', str_starts_with($r, 'mosques') || request('for') === 'mosque'],
    ['packages', 'app.packages', str_starts_with($r, 'packages') || str_starts_with($r, 'subscriptions')],
    ['coupons', 'app.coupons', str_starts_with($r, 'coupons')],
    ['orders', 'app.my_orders', str_starts_with($r, 'orders')],
  ];
@endphp
<header class="glass deskbar">
  <a href="{{ route('landing') }}" class="brand"><x-logo :size="30"/>{{ __('app.brand') }}</a>
  <nav aria-label="Main">
    @foreach ($links as [$name, $label, $on])
      <a href="{{ $name === 'mosques' ? route('shop', ['for' => 'mosque']) : route($name) }}" @class(['on' => $on])>{{ __($label) }}</a>
    @endforeach
  </nav>
  <div class="deskbar-end">
    <a class="round-btn" href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" aria-label="{{ __('app.language') }}"><x-ico name="globe"/></a>
    <x-bell/>
    <a class="round-btn" href="{{ route('cart') }}" aria-label="{{ __('app.cart') }}"><x-ico name="cart"/>@if ($count)<span class="badge">{{ $count }}</span>@endif</a>
    @auth
      <a class="btn btn-ghost btn-sm" href="{{ route('account') }}"><x-ico name="user" :size="18"/>{{ \Illuminate\Support\Str::limit(auth()->user()->name ?: __('app.account'), 14) }}</a>
    @else
      <a class="btn btn-sm" href="{{ route('login') }}">{{ __('app.login') }}</a>
    @endauth
  </div>
</header>
