<x-layouts.app wide>
  <x-topbar/>

  @forelse ($banners as $banner)
    <a href="{{ $banner->link ?: route('shop') }}" class="glass-tint banner">
      <div>
        @if ($banner->tr('tag'))<span class="tag">{{ $banner->tr('tag') }}</span>@endif
        <div class="title">{!! nl2br(e($banner->tr('title'))) !!}</div>
        <span class="btn btn-sm">{{ $banner->tr('button') ?: __('app.order_now') }}</span>
      </div>
      <div style="display:flex;align-items:flex-end;gap:2px">
        @if ($banner->image)
          <img src="{{ asset('storage/'.$banner->image) }}" alt="" style="height:96px">
        @else
          <x-product-art shape="gallon" :height="86"/><x-product-art shape="carton" :height="60"/>
        @endif
      </div>
    </a>
    @break
  @empty
    <a href="{{ route('shop') }}" class="glass-tint banner">
      <div><div class="title">{{ __('app.tagline') }}</div><span class="btn btn-sm">{{ __('app.order_now') }}</span></div>
      <div style="display:flex;align-items:flex-end;gap:2px"><x-product-art shape="gallon" :height="86"/><x-product-art shape="carton" :height="60"/></div>
    </a>
  @endforelse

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
    @foreach ($categories as $cat)
      <a class="glass cat" href="{{ route('shop', ['category' => $cat->slug]) }}"><x-ico :name="$cat->icon" :size="40"/>{{ $cat->tr('name') }}</a>
    @endforeach
    <a class="glass cat" href="{{ route('shop', ['for' => 'mosque']) }}"><x-ico name="mosque" :size="40"/>{{ __('app.mosques') }}</a>
    <a class="glass cat" href="{{ route('packages') }}"><x-ico name="calendar" :size="40"/>{{ __('app.subscriptions') }}</a>
    <a class="glass cat" href="{{ route('wallet') }}"><x-ico name="wallet" :size="40"/>{{ __('app.wallet') }}</a>
  </div>
</x-layouts.app>
