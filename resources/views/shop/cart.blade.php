<x-layouts.app :title="__('app.cart')">
  <x-topbar :title="__('app.cart')" :back="route('shop')" :cart="false"/>
  @if ($lines->isEmpty())
    <div class="glass empty"><x-ico name="cart" :size="56"/><span>{{ __('app.cart_empty') }}</span><a class="btn" href="{{ route('shop') }}">{{ __('app.browse_shop') }}</a></div>
  @else
    <div class="glass list">
      @foreach ($lines as $line)
        <div x-data="cartItem({{ $line->product->id }}, {{ $line->qty }})" x-show="qty > 0">
          <x-product-art :product="$line->product" :height="48"/>
          <div class="grow stack-sm">
            <strong style="font-size:14px">{{ $line->product->tr('name') }}</strong>
            <span class="muted small">{{ $line->product->tr('pack') }}</span>
            <span class="price">{{ money($line->product->price) }} {{ __('app.kwd') }}</span>
          </div>
          <div class="qty">
            <button type="button" class="icon-btn soft" @click="set(qty - 1).then(() => location.reload())" aria-label="-"><x-ico name="minus" :size="16"/></button>
            <span x-text="qty"></span>
            <button type="button" class="icon-btn" @click="set(qty + 1).then(() => location.reload())" aria-label="+"><x-ico name="plus" :size="16"/></button>
          </div>
        </div>
      @endforeach
    </div>
    <div class="glass card totals">
      <div class="grand"><span>{{ __('app.subtotal') }}</span><span>{{ money($subtotal) }} {{ __('app.kwd') }}</span></div>
    </div>
    <div class="grid2">
      <a class="btn" href="{{ route('checkout', ['to' => 'home']) }}"><x-ico name="home" :size="18"/>{{ __('app.delivery_home') }}</a>
      <a class="btn btn-ghost" href="{{ route('checkout', ['to' => 'mosque']) }}"><x-ico name="mosque" :size="18"/>{{ __('app.delivery_to_mosque') }}</a>
    </div>
  @endif
</x-layouts.app>
