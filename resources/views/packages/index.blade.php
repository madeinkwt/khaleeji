<x-layouts.app :title="__('app.packages')">
  <x-topbar :title="__('app.packages')" :back="route('account')"/>
  @auth<a href="{{ route('subscriptions') }}" class="glass list"><div><x-ico name="calendar"/><span class="grow" style="font-weight:700">{{ __('app.my_subscriptions') }}</span><x-ico name="chevron" class="end flip" :size="18"/></div></a>@endauth
  @foreach ($packages as $package)
    <a href="{{ route('packages.show', $package) }}" class="glass card" style="display:flex;gap:14px;align-items:center">
      <x-product-art :product="$package->product" :height="64"/>
      <div class="grow stack-sm" style="flex:1">
        <div class="row-between"><strong>{{ $package->tr('name') }}</strong><span style="display:flex;gap:6px;align-items:center"><x-save-badge :percent="$package->savePercent()"/><span class="pill">{{ __('app.'.$package->period) }}</span></span></div>
        <span class="muted small">{{ trans_choice('app.deliveries_per', $package->deliveries, ['count' => $package->deliveries]) }} · {{ __('app.per_delivery', ['qty' => $package->quantity_per_delivery.' × '.$package->product->tr('name')]) }}</span>
        <div><span class="price">{{ money($package->price) }} {{ __('app.kwd') }}</span> @if ($package->old_price)<span class="old-price">{{ money($package->old_price) }}</span>@endif</div>
      </div>
    </a>
  @endforeach
</x-layouts.app>
