<x-layouts.app :title="__('app.wallet')">
  <x-topbar :title="__('app.wallet')" :back="route('account')"/>
  <div class="glass-tint card stack-sm" style="align-items:center;text-align:center">
    <x-ico name="wallet" :size="36" style="color:var(--azure)"/>
    <span class="muted small">{{ __('app.wallet_balance') }}</span>
    <span class="big-number">{{ money(auth()->user()->wallet_balance) }} <small style="font-size:16px">{{ __('app.kwd') }}</small></span>
  </div>

  <form method="post" class="stack" x-data="{ amount: '{{ old('amount', '10') }}' }">
    @csrf
    <div class="section-title"><h2>{{ __('app.top_up') }}</h2></div>
    <div class="chips">
      @foreach ([5, 10, 20, 50, 100] as $v)
        <button type="button" class="chip" :class="amount == {{ $v }} && 'on'" @click="amount = '{{ $v }}'">{{ $v }} {{ __('app.kwd') }}</button>
      @endforeach
    </div>
    <div class="field"><label>{{ __('app.amount') }}</label><input class="input ltr" name="amount" type="number" min="1" max="1000" step="0.5" x-model="amount" required>@error('amount')<span class="error">{{ $message }}</span>@enderror</div>
    <x-pay-methods :wallet="false"/>
    <p class="muted small" style="margin:0">{{ __('app.wallet_note') }}</p>
    <button class="btn btn-block">{{ __('app.top_up') }}</button>
  </form>

  <div class="section-title"><h2>{{ __('app.transactions') }}</h2></div>
  @if ($transactions->isEmpty())
    <div class="glass empty">{{ __('app.no_transactions') }}</div>
  @else
    <div class="glass list">
      @foreach ($transactions as $tx)
        <div>
          <span class="grow stack-sm"><strong style="font-size:14px">{{ $tx->description ?: __('app.tx_'.$tx->type) }}</strong><span class="muted small">{{ $tx->created_at->translatedFormat('j M Y, g:i a') }}</span></span>
          <span class="price ltr" style="{{ $tx->amount < 0 ? 'color:var(--muted)' : '' }}">{{ $tx->amount > 0 ? '+' : '' }}{{ money($tx->amount) }}</span>
        </div>
      @endforeach
    </div>
    {{ $transactions->links('pagination::simple-default') }}
  @endif
</x-layouts.app>
