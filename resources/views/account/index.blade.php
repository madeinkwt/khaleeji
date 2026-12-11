<x-layouts.app :title="__('app.account')">
  <x-topbar :title="__('app.account')"/>
  <a href="{{ route('account.edit') }}" class="glass card" style="display:flex;align-items:center;gap:14px">
    <span class="round-btn" style="width:56px;height:56px;border-radius:28px"><x-ico name="user" :size="28"/></span>
    <span class="stack-sm" style="flex:1"><strong>{{ $user->name }}</strong><span class="muted small ltr">{{ $user->displayPhone() }}</span></span>
    <x-ico name="edit" :size="18" style="color:var(--azure)"/>
  </a>
  <div class="grid2">
    <a href="{{ route('wallet') }}" class="glass card stack-sm"><x-ico name="wallet" :size="28" style="color:var(--azure)"/><span class="muted small">{{ __('app.wallet') }}</span><strong class="price">{{ money($user->wallet_balance) }} {{ __('app.kwd') }}</strong></a>
    <a href="{{ route('points') }}" class="glass card stack-sm"><x-ico name="star" :size="28" style="color:var(--azure)"/><span class="muted small">{{ __('app.points_title') }}</span><strong class="price">{{ number_format($user->points) }}</strong></a>
  </div>
  <div class="glass list">
    <a href="{{ route('orders') }}"><x-ico name="receipt"/><span class="grow">{{ __('app.my_orders') }}</span><x-ico name="chevron" class="end flip" :size="18"/></a>
    <a href="{{ route('subscriptions') }}"><x-ico name="calendar"/><span class="grow">{{ __('app.my_subscriptions') }}</span><x-ico name="chevron" class="end flip" :size="18"/></a>
    <a href="{{ route('packages') }}"><x-ico name="gift"/><span class="grow">{{ __('app.packages') }}</span><x-ico name="chevron" class="end flip" :size="18"/></a>
    <a href="{{ route('coupons') }}"><x-ico name="ticket"/><span class="grow">{{ __('app.ecoupons') }}</span><x-ico name="chevron" class="end flip" :size="18"/></a>
    <a href="{{ route('addresses') }}"><x-ico name="pin"/><span class="grow">{{ __('app.addresses') }}</span><x-ico name="chevron" class="end flip" :size="18"/></a>
  </div>
  <div class="glass list">
    <a href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}"><x-ico name="globe"/><span class="grow">{{ __('app.language') }}</span><span class="muted small">{{ __('app.switch_lang') }}</span></a>
    <a href="{{ route('faq') }}"><x-ico name="help"/><span class="grow">{{ __('app.faq') }}</span><x-ico name="chevron" class="end flip" :size="18"/></a>
    <a href="{{ route('terms') }}"><x-ico name="receipt"/><span class="grow">{{ __('app.terms') }}</span><x-ico name="chevron" class="end flip" :size="18"/></a>
    <form method="post" action="{{ route('logout') }}">@csrf<x-ico name="logout"/><button class="grow" style="background:none;border:none;text-align:start;padding:0;cursor:pointer;color:var(--warn)">{{ __('app.logout') }}</button></form>
  </div>
</x-layouts.app>
