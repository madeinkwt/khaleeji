@props(['product', 'scroll' => false])
@php $qty = \App\Services\Cart::items()[$product->id] ?? 0; @endphp
<div class="glass pcard" x-data="cartItem({{ $product->id }}, {{ $qty }})">
  <div class="art">
    @if ($product->old_price)<span class="badge-offer">{{ __('app.offer') }}</span>@endif
    <x-product-art :product="$product" :height="112"/>
  </div>
  <span class="name">{{ $product->tr('name') }}</span>
  <span class="pack">{{ $product->tr('pack') ?: ' ' }}</span>
  @if ($product->old_price)<span class="old-price">{{ money($product->old_price) }}</span>@else<span class="small">&nbsp;</span>@endif
  <div class="row">
    <span class="price">{{ money($product->price) }} {{ __('app.kwd') }}</span>
    <template x-if="qty === 0">
      <button type="button" class="icon-btn" @click="set(1)" aria-label="{{ __('app.add_to_cart') }}"><x-ico name="cart" :size="18"/></button>
    </template>
    <template x-if="qty > 0">
      <div class="qty">
        <button type="button" class="icon-btn soft" @click="set(qty - 1)" aria-label="-"><x-ico name="minus" :size="16"/></button>
        <span x-text="qty"></span>
        <button type="button" class="icon-btn" @click="set(qty + 1)" aria-label="+"><x-ico name="plus" :size="16"/></button>
      </div>
    </template>
  </div>
  <div class="pts"><x-ico name="drop" :size="12"/>{{ $product->points() }} {{ __('app.points') }}</div>
</div>
