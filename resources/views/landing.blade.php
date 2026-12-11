<x-layouts.app noTabs wide>
  <header class="glass land-nav">
    <a href="{{ route('landing') }}" class="brand"><x-logo :size="30"/>{{ __('app.brand') }}</a>
    <nav class="land-links">
      <a href="#how">{{ __('land.nav_how') }}</a>
      <a href="#products">{{ __('land.nav_products') }}</a>
      <a href="#packages">{{ __('app.packages') }}</a>
      <a href="#faq">{{ __('app.faq') }}</a>
    </nav>
    <div class="deskbar-end">
      <a class="round-btn" href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" aria-label="{{ __('app.language') }}"><x-ico name="globe"/></a>
      <a class="btn btn-sm" href="{{ route('shop') }}">{{ __('app.order_now') }}</a>
    </div>
  </header>

  <section class="land-hero">
    <div class="land-hero-text">
      <span class="eyebrow">{{ __('land.hero_tag') }}</span>
      <h1>{{ __('land.hero_title') }}</h1>
      <p class="muted">{{ __('land.hero_sub') }}</p>
      <div class="land-cta">
        <a class="btn" href="{{ route('shop') }}"><x-ico name="bag" :size="20"/>{{ __('app.order_now') }}</a>
        <a class="btn btn-ghost" href="{{ route('shop', ['for' => 'mosque']) }}"><x-ico name="mosque" :size="20"/>{{ __('land.cta_mosque') }}</a>
      </div>
      <div class="land-stores">
        @if ($appStore)
          <a class="store-badge" href="{{ $appStore }}" target="_blank" rel="noopener"><x-ico name="phone" :size="18"/><span><small>{{ __('land.store_on') }}</small>{{ __('land.app_store') }}</span></a>
        @endif
        @if ($playStore)
          <a class="store-badge" href="{{ $playStore }}" target="_blank" rel="noopener"><x-ico name="bag" :size="18"/><span><small>{{ __('land.store_on') }}</small>{{ __('land.play_store') }}</span></a>
        @endif
        @if (! $appStore && ! $playStore)
          <span class="glass store"><x-ico name="phone" :size="18"/>{{ __('land.app_soon') }}</span>
        @endif
      </div>
    </div>
    <div class="land-hero-art" aria-hidden="true">
      <img class="hero-side gallon" src="{{ asset('images/demo/gallon.png') }}" alt="">
      <img class="hero-side carton" src="{{ asset('images/demo/carton.png') }}" alt="">
      <img class="hero-bottle" src="{{ asset('images/demo/bottle.png') }}" alt="" fetchpriority="high">
      <span class="hero-float"><x-ico name="wallet" :size="18"/>{{ __('land.hero_float') }}</span>
    </div>
  </section>

  <section class="glass land-trust">
    @foreach (['trust1', 'trust2', 'trust3', 'trust4'] as $key)
      <div><x-ico name="check" :size="18"/>{{ __('land.'.$key) }}</div>
    @endforeach
  </section>

  <section class="stack">
    <div class="section-title"><h2>{{ __('land.formats_title') }}</h2></div>
    <div class="land-formats">
      @foreach ([['cartons', 'carton', route('shop', ['category' => 'cartons'])], ['gallons', 'gallon', route('shop', ['category' => 'gallons'])], ['mosques', 'bottle', route('shop', ['for' => 'mosque'])]] as [$key, $img, $url])
        <a class="format" href="{{ $url }}">
          <div>
            <strong>{{ __('land.fmt_'.$key) }}</strong>
            <span class="muted small">{{ __('land.fmt_'.$key.'_d') }}</span>
            <span class="go">{{ __('land.shop_format') }}<x-ico name="chevron" :size="14" class="flip"/></span>
          </div>
          <img src="{{ asset('images/demo/'.$img.'.png') }}" alt="" loading="lazy">
        </a>
      @endforeach
    </div>
  </section>

  <section class="land-features">
    @foreach ([['home', 'f_home'], ['mosque', 'f_mosque'], ['calendar', 'f_packages'], ['wallet', 'f_wallet'], ['ticket', 'f_coupons'], ['star', 'f_points']] as [$icon, $key])
      <div class="glass card land-feature">
        <span class="land-ic"><x-ico :name="$icon" :size="28"/></span>
        <strong>{{ __('land.'.$key) }}</strong>
        <span class="muted small">{{ __('land.'.$key.'_d', ['earn' => $earn, 'redeem' => $redeem]) }}</span>
      </div>
    @endforeach
  </section>

  <section id="how" class="stack">
    <div class="section-title"><h2>{{ __('land.how_title') }}</h2></div>
    <div class="land-steps">
      @foreach (['bag', 'pin', 'gallon'] as $i => $icon)
        <div class="glass card land-step">
          <span class="land-num">{{ $i + 1 }}</span>
          <x-ico :name="$icon" :size="34"/>
          <strong>{{ __('land.step'.($i + 1)) }}</strong>
          <span class="muted small">{{ __('land.step'.($i + 1).'_d') }}</span>
        </div>
      @endforeach
    </div>
  </section>

  @if ($featured->isNotEmpty())
    <section id="products" class="stack">
      <div class="section-title"><h2>{{ __('app.best_sellers') }}</h2><a href="{{ route('shop') }}">{{ __('app.see_all') }}</a></div>
      <div class="products land-products">
        @foreach ($featured as $product)
          <x-product-card :product="$product"/>
        @endforeach
      </div>
    </section>
  @endif

  @if ($packages->isNotEmpty())
    <section id="packages" class="stack">
      <div class="section-title"><h2>{{ __('app.packages') }}</h2><a href="{{ route('packages') }}">{{ __('app.see_all') }}</a></div>
      <div class="land-packages">
        @foreach ($packages as $package)
          <a href="{{ route('packages.show', $package) }}" class="glass card stack-sm land-package">
            <div class="row-between"><strong>{{ $package->tr('name') }}</strong><span style="display:flex;gap:6px;align-items:center"><x-save-badge :percent="$package->savePercent()"/><span class="pill">{{ __('app.'.$package->period) }}</span></span></div>
            <span class="muted small">{{ trans_choice('app.deliveries_per', $package->deliveries, ['count' => $package->deliveries]) }}</span>
            <div><span class="price" style="font-size:22px">{{ money($package->price) }} {{ __('app.kwd') }}</span> @if ($package->old_price)<span class="old-price">{{ money($package->old_price) }}</span>@endif</div>
            <span class="btn btn-sm">{{ __('app.subscribe') }}</span>
          </a>
        @endforeach
      </div>
    </section>
  @endif

  @if ($certifications->isNotEmpty())
    <section class="stack">
      <div class="section-title"><h2>{{ __('land.cert_title') }}</h2></div>
      <div class="hscroll certs">
        @foreach ($certifications as $cert)
          <div class="glass cert">
            @if ($cert->image)
              <img src="{{ asset('storage/'.$cert->image) }}" alt="">
            @else
              <x-ico name="check" :size="22"/>
            @endif
            <strong>{{ $cert->tr('name') }}</strong>
          </div>
        @endforeach
      </div>
    </section>
  @endif

  @if ($faqs->isNotEmpty())
    <section id="faq" class="stack">
      <div class="section-title"><h2>{{ __('app.faq') }}</h2></div>
      <div class="land-faq" x-data="{ open: null }">
        @foreach ($faqs as $faq)
          <button type="button" class="glass card land-q" @click="open = open === {{ $faq->id }} ? null : {{ $faq->id }}">
            <span class="row-between"><strong>{{ $faq->tr('question') }}</strong><x-ico name="plus" :size="16"/></span>
            <span class="muted small" x-show="open === {{ $faq->id }}" x-cloak>{{ $faq->tr('answer') }}</span>
          </button>
        @endforeach
      </div>
    </section>
  @endif

  <section class="land-final">
    <div>
      <h2>{{ __('land.final_title') }}</h2>
      <p>{{ __('land.final_sub') }}</p>
    </div>
    <a class="btn" href="{{ route('shop') }}">{{ __('app.order_now') }}</a>
    <img src="{{ asset('images/demo/gallon.png') }}" alt="" loading="lazy">
  </section>

  <footer class="land-footer">
    <div class="stack-sm">
      <span class="brand" style="font-size:16px"><x-logo :size="22"/>{{ __('app.brand') }}</span>
      <span class="muted small">© {{ date('Y') }} {{ __('app.brand') }}</span>
    </div>
    <div class="land-footer-links">
      @if ($contact['phone'])<a href="tel:{{ preg_replace('/\s+/', '', $contact['phone']) }}"><x-ico name="phone" :size="16"/><span class="ltr">{{ $contact['phone'] }}</span></a>@endif
      @if ($wa = whatsapp_url($contact['whatsapp']))<a href="{{ $wa }}" target="_blank" rel="noopener"><x-ico name="chat" :size="16"/>{{ __('app.whatsapp') }}</a>@endif
      @if ($contact['email'])<a href="mailto:{{ $contact['email'] }}"><x-ico name="mail" :size="16"/>{{ $contact['email'] }}</a>@endif
      @if (! $contact['phone'] && ! whatsapp_url($contact['whatsapp']) && ! $contact['email'])
        <span class="muted small">{{ __('app.contact_empty') }}</span>
      @endif
    </div>
    <div class="land-footer-links">
      <a href="{{ route('faq') }}">{{ __('app.faq') }}</a>
      <a href="{{ route('terms') }}">{{ __('app.terms') }}</a>
      <a href="{{ route('shop') }}">{{ __('app.order_now') }}</a>
    </div>
  </footer>
</x-layouts.app>
