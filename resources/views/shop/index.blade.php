<x-layouts.app wide :title="__('app.shop')">
  <x-topbar :title="$forMosque ? __('app.mosque_products') : __('app.shop')"/>

  <div class="glass seg">
    <a href="{{ route('shop', array_filter(['category' => $category?->slug])) }}" @class(['on' => ! $forMosque])><x-ico name="home" :size="16"/>{{ __('app.delivery_home') }}</a>
    <a href="{{ route('shop', ['for' => 'mosque']) }}" @class(['on' => $forMosque])><x-ico name="mosque" :size="16"/>{{ __('app.delivery_to_mosque') }}</a>
  </div>
  @if ($forMosque)<p class="muted small" style="margin:0">{{ __('app.mosque_note') }}</p>@endif

  <div class="chips">
    <a class="chip {{ $category ? '' : 'on' }}" href="{{ route('shop', array_filter(['for' => $forMosque ? 'mosque' : null])) }}">{{ __('app.all') }}</a>
    @foreach ($categories as $cat)
      <a class="chip {{ $category?->id === $cat->id ? 'on' : '' }}" href="{{ route('shop', array_filter(['category' => $cat->slug, 'for' => $forMosque ? 'mosque' : null])) }}">{{ $cat->tr('name') }}</a>
    @endforeach
  </div>

  <div class="products">
    @foreach ($products as $product)
      <x-product-card :product="$product"/>
    @endforeach
  </div>

  @if (\App\Services\Cart::count())
    <a href="{{ route('checkout', ['to' => $forMosque ? 'mosque' : 'home']) }}" class="btn btn-block sticky-action">{{ __('app.checkout') }}</a>
  @endif
</x-layouts.app>
