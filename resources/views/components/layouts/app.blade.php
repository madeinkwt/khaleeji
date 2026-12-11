@props(["title" => null, "noTabs" => false, "wide" => false])
@php $rtl = app()->getLocale() === 'ar'; @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#FFFFFF">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ __('app.brand') }}</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&family=Readex+Pro:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
<script defer src="{{ asset('js/alpine.min.js') }}"></script>
<noscript><style>.page-loader { display: none; }</style></noscript>
<script>
  (() => {
    const loader = () => document.getElementById('page-loader');
    const hide = () => loader()?.classList.add('done');
    let timer;
    window.addEventListener('load', hide);
    window.addEventListener('pageshow', (e) => { if (e.persisted) { clearTimeout(timer); hide(); } });
    // Only show on slow navigations so quick pages don't flash.
    const showSoon = () => { clearTimeout(timer); timer = setTimeout(() => loader()?.classList.remove('done'), 250); };
    document.addEventListener('click', (e) => {
      const a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank') return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin || (url.pathname === location.pathname && url.hash)) return;
      showSoon();
    });
    document.addEventListener('submit', (e) => { if (!e.defaultPrevented) showSoon(); });
  })();
</script>
<script>
  function bannerCarousel() {
    return {
      i: 0,
      n: 1,
      timer: null,
      init() {
        this.n = this.$refs.scroller ? this.$refs.scroller.children.length : 1;
        this.play();
      },
      play() {
        this.stop();
        if (this.n < 2) return;
        this.timer = setInterval(() => this.go(this.i + 1), 4500);
      },
      stop() { if (this.timer) clearInterval(this.timer); this.timer = null; },
      destroy() { this.stop(); },
      go(n) {
        const sc = this.$refs.scroller;
        if (!sc) return;
        this.i = ((n % this.n) + this.n) % this.n;
        const slide = sc.children[this.i];
        if (!slide) return;
        const delta = slide.getBoundingClientRect().left - sc.getBoundingClientRect().left;
        if (Math.abs(delta) > 2) sc.scrollBy({ left: delta, behavior: 'smooth' });
      },
      sync() {
        const sc = this.$refs.scroller;
        if (!sc) return;
        const mid = sc.getBoundingClientRect().left + sc.clientWidth / 2;
        let best = 0, bestDist = Infinity;
        [...sc.children].forEach((el, idx) => {
          const r = el.getBoundingClientRect();
          const d = Math.abs(r.left + r.width / 2 - mid);
          if (d < bestDist) { bestDist = d; best = idx; }
        });
        this.i = best;
      },
    };
  }
  function cartItem(id, qty) {
    return {
      qty,
      set(n) {
        n = Math.max(0, n);
        this.qty = n;
        return fetch(@js(route('cart.set')), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
          body: JSON.stringify({ product_id: id, qty: n }),
        }).then(r => r.json()).then(d => {
          document.querySelectorAll('.round-btn .badge, .cart-count').forEach(b => b.textContent = d.count);
          if (!document.querySelector('.round-btn .badge') && d.count) {
            const btn = document.querySelector('a.round-btn[href$="/cart"]');
            if (btn) { const s = document.createElement('span'); s.className = 'badge'; s.textContent = d.count; btn.appendChild(s); }
          }
          return d;
        });
      },
    };
  }
</script>
</head>
<body>
<div class="page-loader" id="page-loader" role="status" aria-label="{{ __('app.brand') }}">
  <img src="{{ asset('images/loading.gif') }}" alt="">
  <span>{{ __('app.brand') }}</span>
</div>
@unless ($noTabs)
  <x-deskbar/>
@endunless
<main @class(['app', 'wide' => $wide, 'has-deskbar' => ! $noTabs])>
  @if (session('ok'))
    <div class="glass flash" x-data="{ s: true }" x-show="s" x-init="setTimeout(() => s = false, 3500)">{{ session('ok') }}</div>
  @endif
  @if (session('err'))
    <div class="glass flash err">{{ session('err') }}</div>
  @endif
  {{ $slot }}
</main>
@unless ($noTabs)
  @php $r = request()->route()?->getName() ?? ''; @endphp
  <nav class="glass tabbar" aria-label="Main">
    <a href="{{ route('home') }}" @class(['on' => $r === 'home'])><x-ico name="home"/>{{ __('app.home') }}</a>
    <a href="{{ route('shop') }}" @class(['on' => str_starts_with($r, 'shop') || str_starts_with($r, 'cart') || str_starts_with($r, 'checkout') || str_starts_with($r, 'mosques')])><x-ico name="bag"/>{{ __('app.shop') }}</a>
    <a href="{{ route('coupons') }}" @class(['on' => str_starts_with($r, 'coupons')])><x-ico name="ticket"/>{{ __('app.coupons') }}</a>
    <a href="{{ route('orders') }}" @class(['on' => str_starts_with($r, 'orders')])><x-ico name="receipt"/>{{ __('app.my_orders') }}</a>
    <a href="{{ route('account') }}" @class(['on' => in_array(explode('.', $r)[0], ['account', 'addresses', 'wallet', 'points', 'faq', 'packages', 'subscriptions'])])><x-ico name="user"/>{{ __('app.account') }}</a>
  </nav>
@endunless
</body>
</html>
