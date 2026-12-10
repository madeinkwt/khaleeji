@props(["title" => null, "noTabs" => false, "wide" => false])
@php $rtl = app()->getLocale() === 'ar'; @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#F5F9FC">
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
<script>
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
