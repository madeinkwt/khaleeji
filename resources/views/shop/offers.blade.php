<x-layouts.app :title="__('app.offers')">
  <x-topbar :title="__('app.offers')" :back="route('home')"/>
  @if ($offers->isEmpty())
    <div class="glass empty"><x-ico name="tag" :size="48"/>{{ __('app.no_offers') }}</div>
  @else
    <div class="stack">
      @foreach ($offers as $offer)
        <div class="glass card stack-sm">
          <div class="row-between"><strong>{{ $offer->tr('name') }}</strong><span class="price">{{ money($offer->bundleTotal()) }} {{ __('app.kwd') }}</span></div>
          @if ($offer->tr('description'))<span class="muted small">{{ $offer->tr('description') }}</span>@endif
          <span class="muted small">{{ $offer->activeItems()->map(fn ($item) => $item->quantity.' × '.$item->product->tr('name'))->join(' · ') }}</span>
          @if ($offer->activeItems()->isNotEmpty())
            <form method="post" action="{{ route('offers.add', $offer) }}">@csrf<button class="btn btn-sm" style="align-self:flex-start">{{ __('app.add_bundle') }}</button></form>
          @endif
        </div>
      @endforeach
    </div>
  @endif
  @if ($products->isNotEmpty())
    <div class="section-title"><h2>{{ __('app.offers') }}</h2></div>
    <div class="products">
      @foreach ($products as $product)
        <x-product-card :product="$product"/>
      @endforeach
    </div>
  @endif
</x-layouts.app>
