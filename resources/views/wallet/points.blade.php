<x-layouts.app :title="__('app.points_title')">
  <x-topbar :title="__('app.points_title')" :back="route('account')"/>
  <div class="glass-tint card stack-sm" style="align-items:center;text-align:center">
    <x-ico name="star" :size="36" style="color:var(--azure)"/>
    <span class="big-number">{{ number_format(auth()->user()->points) }}</span>
    <span class="muted small">≈ {{ money(\App\Services\Loyalty::valueOf(auth()->user()->points)) }} {{ __('app.kwd') }}</span>
  </div>
  <div class="grid2">
    <div class="glass card stack-sm" style="text-align:center"><strong style="color:var(--gulf)">{{ __('app.earn') }}</strong><span class="small muted">{{ $earn }} {{ __('app.points') }} / 1 {{ __('app.kwd') }}</span></div>
    <div class="glass card stack-sm" style="text-align:center"><strong style="color:var(--gulf)">{{ __('app.use') }}</strong><span class="small muted">{{ $redeem }} {{ __('app.points') }} = 1 {{ __('app.kwd') }}</span></div>
  </div>
  <p class="muted small" style="margin:0">{{ __('app.points_how', ['earn' => $earn, 'redeem' => $redeem]) }}</p>
  <div class="section-title"><h2>{{ __('app.points_history') }}</h2></div>
  @if ($history->isEmpty())
    <div class="glass empty">{{ __('app.no_transactions') }}</div>
  @else
    <div class="glass list">
      @foreach ($history as $p)
        <div><span class="grow stack-sm"><strong style="font-size:14px">{{ __('app.pt_'.$p->reason) }} <span class="ltr muted small">{{ $p->reference }}</span></strong><span class="muted small">{{ $p->created_at->translatedFormat('j M Y') }}</span></span><span class="price ltr">{{ $p->points > 0 ? '+' : '' }}{{ $p->points }}</span></div>
      @endforeach
    </div>
  @endif
</x-layouts.app>
