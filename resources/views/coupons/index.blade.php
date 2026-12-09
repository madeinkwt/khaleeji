<x-layouts.app :title="__('app.ecoupons')">
  <x-topbar :title="__('app.ecoupons')"/>
  <div x-data="{ buy: null, use: null }" class="stack">

    @auth
      <div class="section-title"><h2>{{ __('app.my_coupons') }}</h2></div>
      @forelse ($mine as $c)
        <div class="glass coupon-card">
          <x-product-art :product="$c->product" :height="56"/>
          <div class="grow stack-sm" style="flex:1">
            <strong style="font-size:14px">{{ $c->product->tr('name') }}</strong>
            <span class="muted small">{{ trans_choice('app.coupons_left', $c->remaining, ['count' => $c->remaining, 'total' => $c->total]) }}</span>
          </div>
          <button type="button" class="btn btn-sm" @click="use = {{ $c->id }}">{{ __('app.use_coupons') }}</button>
        </div>
        <template x-if="use === {{ $c->id }}">
          <div class="sheet-wrap" @click.self="use = null">
            <form method="post" action="{{ route('coupons.use', $c) }}" class="sheet" x-data="{ q: 1 }">
              @csrf
              <div class="row-between"><strong>{{ __('app.how_many') }}</strong><button type="button" class="round-btn" @click="use = null" aria-label="{{ __('app.cancel') }}"><x-ico name="close" :size="16"/></button></div>
              <div class="row-between glass card">
                <span>{{ $c->product->tr('name') }}</span>
                <div class="qty">
                  <button type="button" class="icon-btn soft" @click="q = Math.max(1, q - 1)">−</button>
                  <span x-text="q"></span>
                  <button type="button" class="icon-btn" @click="q = Math.min({{ $c->remaining }}, q + 1)">+</button>
                </div>
                <input type="hidden" name="qty" :value="q">
              </div>
              @if ($addresses->isEmpty())
                <a class="btn btn-ghost" href="{{ route('addresses.create', ['return' => route('coupons')]) }}">+ {{ __('app.add_address') }}</a>
              @else
                <div class="glass list">
                  @foreach ($addresses as $i => $a)
                    <label class="radio-card"><input type="radio" name="address_id" value="{{ $a->id }}" @checked($i === 0)><span class="grow muted small">{{ $a->summary() }}</span></label>
                  @endforeach
                </div>
                <button class="btn btn-block">{{ __('app.confirm') }}</button>
              @endif
            </form>
          </div>
        </template>
      @empty
        <div class="glass empty"><x-ico name="ticket" :size="48"/>{{ __('app.no_coupons') }}</div>
      @endforelse
    @endauth

    <div class="section-title"><h2>{{ __('app.buy_coupons') }}</h2></div>
    @foreach ($books as $book)
      <div class="glass coupon-card">
        <x-product-art :product="$book->product" :height="56"/>
        <div class="stack-sm" style="flex:1">
          <strong style="font-size:14px">{{ $book->tr('name') }}</strong>
          <span class="muted small">{{ __('app.coupons_count', ['count' => $book->coupons]) }} @if ($book->bonus_coupons)<span class="pill">{{ __('app.bonus', ['count' => $book->bonus_coupons]) }}</span>@endif</span>
          <span class="price">{{ money($book->price) }} {{ __('app.kwd') }}</span>
        </div>
        @auth
          <button type="button" class="icon-btn" @click="buy = {{ $book->id }}" aria-label="{{ __('app.buy_coupons') }}"><x-ico name="plus" :size="18"/></button>
        @else
          <a class="icon-btn" href="{{ route('login') }}" aria-label="{{ __('app.login') }}"><x-ico name="plus" :size="18"/></a>
        @endauth
      </div>
      @auth
      <template x-if="buy === {{ $book->id }}">
        <div class="sheet-wrap" @click.self="buy = null">
          <form method="post" action="{{ route('coupons.buy', $book) }}" class="sheet">
            @csrf
            <div class="row-between"><strong>{{ $book->tr('name') }}</strong><button type="button" class="round-btn" @click="buy = null" aria-label="{{ __('app.cancel') }}"><x-ico name="close" :size="16"/></button></div>
            <x-pay-methods :balance="auth()->user()->wallet_balance"/>
            <button class="btn btn-block">{{ __('app.pay_now') }} · {{ money($book->price) }} {{ __('app.kwd') }}</button>
          </form>
        </div>
      </template>
      @endauth
    @endforeach

    @auth
      <form method="post" action="{{ route('coupons.paper') }}" class="glass card stack-sm">
        @csrf
        <strong>{{ __('app.paper_coupon') }}</strong>
        <div style="display:flex;gap:8px">
          <input class="input ltr" name="code" placeholder="{{ __('app.coupon_code') }}" required maxlength="40" style="text-transform:uppercase">
          <button class="btn">{{ __('app.redeem') }}</button>
        </div>
      </form>
    @endauth
  </div>
</x-layouts.app>
