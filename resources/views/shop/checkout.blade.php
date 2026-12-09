<x-layouts.app :title="__('app.checkout')">
  <x-topbar :title="__('app.checkout')" :back="route('cart')" :cart="false"/>

  <div class="glass seg">
    <a href="{{ route('checkout', ['to' => 'home']) }}" @class(['on' => $destination === 'home'])><x-ico name="home" :size="16"/>{{ __('app.to_home') }}</a>
    <a href="{{ route('checkout', ['to' => 'mosque']) }}" @class(['on' => $destination === 'mosque'])><x-ico name="mosque" :size="16"/>{{ __('app.to_mosque') }}</a>
  </div>

  <form method="post" action="{{ route('checkout') }}" class="stack"
        x-data="{ fee: {{ $fee }}, usePoints: false, subtotal: {{ $subtotal }}, pointsValue: {{ $redeemValue }},
                  get total() { return Math.max(0, this.subtotal + this.fee - (this.usePoints ? this.pointsValue : 0)) } }">
    @csrf
    <input type="hidden" name="destination" value="{{ $destination }}">

    <div class="stack-sm">
      <div class="row-between"><strong class="muted small">{{ __('app.deliver_to') }}</strong>
        @if ($destination === 'home')
          <a class="small" style="color:var(--azure);font-weight:700" href="{{ route('addresses.create', ['return' => route('checkout', ['to' => 'home'])]) }}">+ {{ __('app.add_address') }}</a>
        @endif
      </div>
      @if ($destination === 'home')
        @if ($addresses->isEmpty())
          <a href="{{ route('addresses.create', ['return' => route('checkout', ['to' => 'home'])]) }}" class="glass empty"><x-ico name="pin" :size="40"/>{{ __('app.add_address') }}</a>
        @else
          <div class="glass list">
            @foreach ($addresses as $a)
              <label class="radio-card">
                <input type="radio" name="address_id" value="{{ $a->id }}" @checked($address?->id === $a->id) @change="fee = {{ (float) $a->area->delivery_fee }}">
                <span class="grow stack-sm"><strong style="font-size:14px">{{ $a->label ?: __('app.'.($a->type === 'apartment' ? 'apartment_t' : $a->type)) }}</strong><span class="muted small">{{ $a->summary() }}</span></span>
              </label>
            @endforeach
          </div>
        @endif
        @error('address_id')<span class="error">{{ $message }}</span>@enderror
      @else
        <a href="{{ route('mosques', ['return' => route('checkout', ['to' => 'mosque'])]) }}" class="glass list">
          <div>
            <x-ico name="mosque" :size="24"/>
            <span class="grow stack-sm">
              @if ($mosque)
                <strong style="font-size:14px">{{ $mosque->tr('name') }}</strong><span class="muted small">{{ $mosque->area->tr('name') }}</span>
              @else
                <strong style="font-size:14px">{{ __('app.select_mosque') }}</strong>
              @endif
            </span>
            <span class="small" style="color:var(--azure);font-weight:700">{{ $mosque ? __('app.change') : __('app.choose') }}</span>
          </div>
        </a>
        <input type="hidden" name="mosque_id" value="{{ $mosque?->id }}">
        @error('mosque_id')<span class="error">{{ $message }}</span>@enderror
        <p class="muted small" style="margin:0">{{ __('app.mosque_note') }}</p>
      @endif
    </div>

    <div class="glass list">
      @foreach ($lines as $line)
        <div><x-product-art :product="$line->product" :height="40"/><span class="grow small"><strong>{{ $line->product->tr('name') }}</strong> × {{ $line->qty }}</span><span class="price small">{{ money($line->total) }}</span></div>
      @endforeach
    </div>

    <x-pay-methods :balance="auth()->user()->wallet_balance"/>

    @if ($redeemable > 0)
      <label class="glass radio-card">
        <x-ico name="star"/>
        <span class="grow stack-sm"><strong style="font-size:14px">{{ __('app.use_points') }}</strong><span class="muted small">{{ __('app.you_have_points', ['points' => auth()->user()->points, 'value' => money(\App\Services\Loyalty::valueOf(auth()->user()->points))]) }}</span></span>
        <input type="checkbox" class="toggle" name="use_points" value="1" x-model="usePoints">
      </label>
    @endif

    <div class="field">
      <label for="notes">{{ __('app.notes') }} <span class="muted">({{ __('app.optional') }})</span></label>
      <textarea id="notes" name="notes" class="input" rows="2" maxlength="500">{{ old('notes') }}</textarea>
    </div>

    <div class="glass card totals">
      <div><span>{{ __('app.subtotal') }}</span><span>{{ money($subtotal) }}</span></div>
      <div><span>{{ __('app.delivery_fee') }}</span><span x-text="fee > 0 ? fee.toFixed(3) : @js(__('app.free'))"></span></div>
      <div x-show="usePoints"><span>{{ __('app.discount') }}</span><span>-{{ money($redeemValue) }}</span></div>
      <div class="grand"><span>{{ __('app.total') }}</span><span><span x-text="total.toFixed(3)"></span> {{ __('app.kwd') }}</span></div>
    </div>

    <button class="btn btn-block sticky-action">{{ __('app.place_order') }}</button>
  </form>
</x-layouts.app>
