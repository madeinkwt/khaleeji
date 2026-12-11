<x-layouts.app wide>
  <x-topbar bell/>

  <x-banner-carousel :banners="$banners"/>

  @auth
    <div class="wallet-strip">
      <a class="glass card wallet-bit" href="{{ route('wallet') }}">
        <x-ico name="wallet" :size="22"/>
        <span class="stack-sm"><span class="muted small">{{ __('app.wallet_balance') }}</span><strong class="price">{{ money(auth()->user()->wallet_balance) }} {{ __('app.kwd') }}</strong></span>
      </a>
      <a class="glass card wallet-bit" href="{{ route('points') }}">
        <x-ico name="star" :size="22"/>
        <span class="stack-sm"><span class="muted small">{{ __('app.points_title') }}</span><strong class="price">{{ number_format(auth()->user()->points) }} {{ __('app.points') }}</strong></span>
      </a>
    </div>
  @endauth

  <div class="section-title"><h2>{{ __('app.promotions') }}</h2><a href="{{ route('offers') }}">{{ __('app.see_all') }}</a></div>
  @if ($offers->isEmpty())
    <div class="glass empty"><x-ico name="tag" :size="40"/>{{ __('app.no_offers') }}</div>
  @else
    <div class="hscroll">
      @foreach ($offers as $offer)
        <div class="glass offer-card">
          @if ($offer->image)
            <img src="{{ asset('storage/'.$offer->image) }}" alt="">
          @else
            <span class="offer-art"><x-ico name="tag" :size="28"/></span>
          @endif
          <strong>{{ $offer->tr('name') }}</strong>
          @if ($offer->tr('description'))<span class="muted small">{{ $offer->tr('description') }}</span>@endif
          <span class="muted small">{{ trans_choice('app.bundle_items', $offer->activeItems()->count(), ['count' => $offer->activeItems()->count()]) }}</span>
          <div class="row-between">
            <span class="price">{{ money($offer->bundleTotal()) }} {{ __('app.kwd') }}</span>
            @if ($offer->activeItems()->isNotEmpty())
              <form method="post" action="{{ route('offers.add', $offer) }}">@csrf<button class="btn btn-sm">{{ __('app.add_bundle') }}</button></form>
            @endif
          </div>
        </div>
      @endforeach
    </div>
  @endif

  @auth
    <div class="section-title"><h2>{{ __('app.order_again') }}</h2>@if ($recentOrders->isNotEmpty())<a href="{{ route('orders') }}">{{ __('app.see_all') }}</a>@endif</div>
    @if ($recentOrders->isEmpty())
      <div class="glass empty"><x-ico name="receipt" :size="40"/>{{ __('app.no_recent_orders') }}<a class="btn btn-sm" href="{{ route('shop') }}">{{ __('app.browse_shop') }}</a></div>
    @else
      <div class="stack">
        @foreach ($recentOrders as $order)
          <div class="glass card order-again">
            <a href="{{ route('orders.show', $order->number) }}" class="grow stack-sm">
              <strong class="ltr">#{{ $order->number }}</strong>
              <span class="muted small">{{ $order->items->pluck('name')->take(3)->join(' · ') }}</span>
              <span class="price small">{{ money($order->total) }} {{ __('app.kwd') }}</span>
            </a>
            <form method="post" action="{{ route('orders.reorder', $order->number) }}">@csrf<button class="btn btn-sm">{{ __('app.reorder') }}</button></form>
          </div>
        @endforeach
      </div>
    @endif
  @endauth

  @if ($featured->isNotEmpty())
    <div class="section-title"><h2>{{ __('app.best_sellers') }}</h2><a href="{{ route('shop') }}">{{ __('app.see_all') }}</a></div>
    <div class="hscroll">
      @foreach ($featured as $product)
        <x-product-card :product="$product"/>
      @endforeach
    </div>
  @endif

  <div class="section-title"><h2>{{ __('app.categories') }}</h2></div>
  <div class="cats">
    <a class="glass cat" href="{{ route('offers') }}"><x-ico name="tag" :size="40"/>{{ __('app.offers') }}</a>
    <a class="glass cat" href="{{ route('coupons') }}"><x-ico name="ticket" :size="40"/>{{ __('app.coupons') }}</a>
    @foreach ($categories as $cat)
      @continue($cat->slug === 'offers')
      <a class="glass cat" href="{{ route('shop', ['category' => $cat->slug]) }}"><x-ico :name="$cat->icon" :size="40"/>{{ $cat->tr('name') }}</a>
    @endforeach
    <a class="glass cat" href="{{ route('shop', ['for' => 'mosque']) }}"><x-ico name="mosque" :size="40"/>{{ __('app.mosques') }}</a>
    <a class="glass cat" href="{{ route('packages') }}"><x-ico name="calendar" :size="40"/>{{ __('app.subscriptions') }}</a>
    <a class="glass cat" href="{{ route('wallet') }}"><x-ico name="wallet" :size="40"/>{{ __('app.wallet') }}</a>
  </div>

  <div class="section-title"><h2>{{ __('app.packages') }}</h2><a href="{{ route('packages') }}">{{ __('app.see_all') }}</a></div>
  @if ($packages->isEmpty())
    <div class="glass empty"><x-ico name="calendar" :size="40"/>{{ __('app.no_packages') }}</div>
  @else
    <div class="hscroll">
      @foreach ($packages as $package)
        <a href="{{ route('packages.show', $package) }}" class="glass offer-card">
          <div class="row-between"><strong>{{ $package->tr('name') }}</strong><x-save-badge :percent="$package->savePercent()"/></div>
          <span class="muted small">{{ trans_choice('app.deliveries_per', $package->deliveries, ['count' => $package->deliveries]) }}</span>
          <div>
            <span class="price">{{ money($package->price) }} {{ __('app.kwd') }}</span>
            @if ($package->savePercent())<span class="old-price">{{ money($package->compareTotal()) }}</span>@endif
          </div>
        </a>
      @endforeach
    </div>
  @endif

  <x-contact-strip :contact="$contact"/>
</x-layouts.app>
