<x-layouts.app :title="$package->tr('name')">
  <x-topbar :title="$package->tr('name')" :back="route('packages')"/>
  <div class="glass-tint card" style="display:flex;gap:14px;align-items:center">
    <x-product-art :product="$package->product" :height="80"/>
    <div class="stack-sm">
      <span class="pill">{{ __('app.'.$package->period) }}</span>
      <strong>{{ trans_choice('app.deliveries_per', $package->deliveries, ['count' => $package->deliveries]) }}</strong>
      <span class="muted small">{{ __('app.per_delivery', ['qty' => $package->quantity_per_delivery.' × '.$package->product->tr('name')]) }}</span>
      <span class="price">{{ money($package->price) }} {{ __('app.kwd') }}</span>
      <x-save-badge :percent="$package->savePercent()"/>
      @if ($package->savePercent())<span class="old-price">{{ money($package->compareTotal()) }} {{ __('app.kwd') }}</span>@endif
    </div>
  </div>
  @if ($package->tr('description'))<p class="muted" style="margin:0">{{ $package->tr('description') }}</p>@endif

  <form method="post" class="stack">
    @csrf
    @if ($package->mosque_eligible)
      <div class="glass seg">
        <a href="{{ route('packages.show', [$package, 'to' => 'home']) }}" @class(['on' => $destination === 'home'])><x-ico name="home" :size="16"/>{{ __('app.to_home') }}</a>
        <a href="{{ route('packages.show', [$package, 'to' => 'mosque']) }}" @class(['on' => $destination === 'mosque'])><x-ico name="mosque" :size="16"/>{{ __('app.to_mosque') }}</a>
      </div>
    @endif
    <input type="hidden" name="destination" value="{{ $destination }}">

    @if ($destination === 'home')
      <div class="row-between"><strong class="muted small">{{ __('app.deliver_to') }}</strong><a class="small" style="color:var(--azure);font-weight:700" href="{{ route('addresses.create', ['return' => url()->current()]) }}">+ {{ __('app.add_address') }}</a></div>
      @if ($addresses->isNotEmpty())
        <div class="glass list">
          @foreach ($addresses as $i => $a)
            <label class="radio-card"><input type="radio" name="address_id" value="{{ $a->id }}" @checked($i === 0)><span class="grow stack-sm"><strong style="font-size:14px">{{ $a->label ?: __('app.'.($a->type === 'apartment' ? 'apartment_t' : $a->type)) }}</strong><span class="muted small">{{ $a->summary() }}</span></span></label>
          @endforeach
        </div>
      @endif
      @error('address_id')<span class="error">{{ $message }}</span>@enderror
    @else
      <a href="{{ route('mosques', ['return' => route('packages.show', [$package, 'to' => 'mosque'])]) }}" class="glass list"><div><x-ico name="mosque" :size="24"/><span class="grow"><strong style="font-size:14px">{{ $mosque ? $mosque->tr('name') : __('app.select_mosque') }}</strong></span><span class="small" style="color:var(--azure);font-weight:700">{{ $mosque ? __('app.change') : __('app.choose') }}</span></div></a>
      <input type="hidden" name="mosque_id" value="{{ $mosque?->id }}">
      @error('mosque_id')<span class="error">{{ $message }}</span>@enderror
    @endif

    <label class="glass radio-card">
      <x-ico name="wallet"/>
      <span class="grow stack-sm"><strong style="font-size:14px">{{ __('app.auto_renew') }}</strong><span class="muted small">{{ __('app.auto_renew_note') }}</span></span>
      <input type="checkbox" class="toggle" name="auto_renew" value="1" checked>
    </label>

    <x-pay-methods :balance="auth()->user()->wallet_balance"/>
    <button class="btn btn-block sticky-action">{{ __('app.subscribe') }} · {{ money($package->price) }} {{ __('app.kwd') }}</button>
  </form>
</x-layouts.app>
